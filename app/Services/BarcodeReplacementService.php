<?php

namespace App\Services;

use App\Enums\BatchType;
use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Models\ItemBatchSupersession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Mengganti barcode: satu atau banyak barcode lama -> satu barcode baru.
 *
 * Dua kasus nyata di CSSD:
 *  - Cetak ulang  : label rusak/hilang/tak terbaca. 1 lama -> 1 baru, isi sama.
 *  - Rakit set    : beberapa alat lepasan yang sudah bersih dirakit jadi satu set.
 *                   N lama -> 1 baru bertipe Set.
 *
 * Barcode lama TIDAK dihapus: statusnya menjadi "superseded" dan ditautkan ke
 * barcode baru, sehingga riwayat tetap utuh untuk audit kehilangan alat.
 * Barcode baru mewarisi status siklus barcode lama (mis. tetap "Inspeksi & Pengemasan").
 */
class BarcodeReplacementService
{
    public const CONTEXT = 'Ganti Barcode';

    public function __construct(
        private readonly PublicCodeGenerator $codes,
        private readonly ItemBatchTransitionService $transitions,
    ) {}

    /** Cetak ulang label yang rusak/hilang: isi batch tidak berubah. */
    public function reprint(string $oldCode, User $actor, string $reason): ItemBatch
    {
        $old = ItemBatch::query()->where('public_code', PublicCodeGenerator::normalize($oldCode))->first();

        if (! $old) {
            throw InvalidTransitionException::codeNotFound($oldCode);
        }

        return $this->replace(
            [$oldCode],
            $actor,
            $reason,
            $old->batch_type,
            $old->instrument_set_id,
            $old->item_id,
            $old->quantity,
        );
    }

    /** Beberapa batch bersih dirakit menjadi satu set baru. */
    public function assembleSet(array $oldCodes, int $instrumentSetId, User $actor, string $reason): ItemBatch
    {
        return $this->replace($oldCodes, $actor, $reason, BatchType::Set, $instrumentSetId, null, 1);
    }

    /**
     * @param  array<int, string>  $oldCodes
     *
     * @throws InvalidTransitionException
     */
    public function replace(
        array $oldCodes,
        User $actor,
        string $reason,
        BatchType $newType,
        ?int $instrumentSetId,
        ?int $itemId,
        ?int $quantity,
    ): ItemBatch {
        $codes = collect($oldCodes)
            ->map(fn ($c) => PublicCodeGenerator::normalize((string) $c))
            ->filter()
            ->unique()
            ->values();

        $reason = trim($reason);

        if ($codes->isEmpty()) {
            throw InvalidTransitionException::rejected('Pilih minimal satu barcode lama.');
        }

        if ($reason === '') {
            throw InvalidTransitionException::rejected('Alasan penggantian wajib diisi.');
        }

        if ($newType === BatchType::Set && ! $instrumentSetId) {
            throw InvalidTransitionException::rejected('Pilih set alat untuk barcode baru.');
        }

        if ($newType === BatchType::Individual && (! $itemId || ! $quantity || $quantity < 1)) {
            throw InvalidTransitionException::rejected('Pilih alat dan jumlah untuk barcode baru.');
        }

        return DB::transaction(function () use ($codes, $actor, $reason, $newType, $instrumentSetId, $itemId, $quantity) {
            // Dikunci urut id supaya dua penggantian bersamaan tidak saling deadlock.
            $olds = ItemBatch::query()
                ->whereIn('public_code', $codes->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $missing = $codes->diff($olds->pluck('public_code'));
            if ($missing->isNotEmpty()) {
                throw InvalidTransitionException::codeNotFound($missing->first());
            }

            foreach ($olds as $old) {
                $oldStatus = ItemBatchStatus::from($old->status);

                if ($oldStatus->isTerminal()) {
                    throw InvalidTransitionException::inactive(
                        $oldStatus,
                        $oldStatus === ItemBatchStatus::Superseded
                            ? ItemBatchSupersession::with('newBatch')->where('old_item_batch_id', $old->id)->first()?->newBatch?->public_code
                            : null,
                    );
                }
            }

            if ($olds->pluck('status')->unique()->count() > 1) {
                throw InvalidTransitionException::rejected(
                    'Semua barcode lama harus berada di tahap yang sama sebelum digabung.'
                );
            }

            if ($olds->pluck('origin_unit_id')->unique()->count() > 1) {
                throw InvalidTransitionException::rejected('Barcode dari unit asal yang berbeda tidak boleh digabung.');
            }

            $first = $olds->first();
            $status = ItemBatchStatus::from($first->status);
            $now = now();

            $sameOrder = $olds->pluck('current_delivery_order_id')->unique()->count() === 1;
            $sameLine = $olds->pluck('delivery_order_line_id')->unique()->count() === 1;
            $sameMethod = $olds->pluck('sterilization_method')->map(fn ($m) => $m?->value)->unique()->count() === 1;

            $new = ItemBatch::create([
                'public_code' => $this->codes->generate(),
                'batch_type' => $newType,
                'instrument_set_id' => $newType === BatchType::Set ? $instrumentSetId : null,
                'item_id' => $newType === BatchType::Individual ? $itemId : null,
                'quantity' => $newType === BatchType::Set ? 1 : $quantity,
                'status' => $status->value,
                'status_changed_at' => $now,
                'sterilization_method' => $sameMethod ? $first->sterilization_method : null,
                'origin_unit_id' => $first->origin_unit_id,
                'current_delivery_order_id' => $sameOrder ? $first->current_delivery_order_id : null,
                'delivery_order_line_id' => $sameLine ? $first->delivery_order_line_id : null,
            ]);

            $oldCodes = $olds->pluck('public_code')->all();

            $this->transitions->writeEvent($new, null, $status, $actor, [
                'input_method' => ScanInputMethod::Manual,
                'station_context' => self::CONTEXT,
                'note' => 'Barcode pengganti untuk '.implode(', ', $oldCodes).'. '.$reason,
                'metadata' => ['replaces' => $oldCodes],
            ]);

            foreach ($olds as $old) {
                $old->update(['status' => ItemBatchStatus::Superseded->value, 'status_changed_at' => $now]);

                $this->transitions->writeEvent($old, $status, ItemBatchStatus::Superseded, $actor, [
                    'input_method' => ScanInputMethod::Manual,
                    'station_context' => self::CONTEXT,
                    'note' => "Diganti oleh {$new->public_code}. {$reason}",
                    'metadata' => ['replaced_by' => $new->public_code],
                ]);

                ItemBatchSupersession::create([
                    'old_item_batch_id' => $old->id,
                    'new_item_batch_id' => $new->id,
                    'created_by_user_id' => $actor->id,
                    'reason' => $reason,
                ]);
            }

            return $new->refresh();
        });
    }
}
