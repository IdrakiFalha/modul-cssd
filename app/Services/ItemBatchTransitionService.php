<?php

namespace App\Services;

use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Enums\ScanStation;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\ItemBatchSupersession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mengubah status batch lewat scan.
 *
 * Jaminan:
 *  - Atomik: update status + tulis event dalam satu DB::transaction().
 *  - Aman bersamaan: baris batch dikunci (lockForUpdate) sebelum status dibaca,
 *    sehingga dua petugas yang memindai label sama bersamaan tidak saling menimpa.
 *  - Idempotent: scan ganda di stasiun yang sama tidak membuat event ganda.
 */
class ItemBatchTransitionService
{
    /**
     * Memproses satu scan label di sebuah stasiun.
     *
     * Mengembalikan event perpindahan. Bila scan ini ganda (batch sudah berada di status
     * tujuan stasiun), yang dikembalikan adalah event asli dan $event->wasRecentlyCreated
     * bernilai false — tidak ada baris baru yang ditulis.
     *
     * @throws InvalidTransitionException bila kode tak dikenal atau perpindahan melanggar alur
     */
    public function scan(string $rawCode, ScanStation $station, User $actor, ScanInputMethod $method): ItemBatchEvent
    {
        $code = PublicCodeGenerator::normalize($rawCode);

        if ($code === '') {
            throw InvalidTransitionException::codeNotFound($rawCode);
        }

        return DB::transaction(function () use ($code, $station, $actor, $method) {
            $batch = ItemBatch::query()->where('public_code', $code)->lockForUpdate()->first();

            if (! $batch) {
                throw InvalidTransitionException::codeNotFound($code);
            }

            // Kolom status di ItemBatch (Hari 4) berupa string; diterjemahkan ke enum di sini.
            $from = ItemBatchStatus::from($batch->status);
            $target = $station->targetStatus();

            // Scan ganda: sudah di tujuan -> kembalikan jejak aslinya, jangan tulis apa pun.
            if ($from === $target) {
                return ItemBatchEvent::query()
                    ->where('item_batch_id', $batch->id)
                    ->where('to_status', $target->value)
                    ->orderByDesc('occurred_at')
                    ->orderByDesc('id')
                    ->first()
                    ?? new ItemBatchEvent([
                        'item_batch_id' => $batch->id,
                        'to_status' => $target,
                        'occurred_at' => $batch->status_changed_at,
                    ]);
            }

            if ($from->isTerminal()) {
                $replacement = $from === ItemBatchStatus::Superseded
                    ? ItemBatchSupersession::with('newBatch')->where('old_item_batch_id', $batch->id)->first()?->newBatch?->public_code
                    : null;

                throw InvalidTransitionException::inactive($from, $replacement);
            }

            if (! $from->canTransitionTo($target)) {
                throw InvalidTransitionException::wrongStation($station, $from);
            }

            $batch->update(['status' => $target->value, 'status_changed_at' => now()]);

            return $this->writeEvent($batch, $from, $target, $actor, [
                'input_method' => $method,
                'station_context' => $station->value,
            ]);
        });
    }

    /**
     * Menulis satu baris jejak audit. Dipakai juga oleh BarcodeReplacementService.
     *
     * @param  array{input_method?: ScanInputMethod, station_context?: ?string, note?: ?string, metadata?: ?array}  $extra
     */
    public function writeEvent(ItemBatch $batch, ?ItemBatchStatus $from, ItemBatchStatus $to, ?User $actor, array $extra = []): ItemBatchEvent
    {
        return ItemBatchEvent::create([
            'item_batch_id' => $batch->id,
            'delivery_order_id' => $batch->current_delivery_order_id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor?->id,
            'input_method' => $extra['input_method'] ?? ScanInputMethod::Manual,
            'station_context' => $extra['station_context'] ?? null,
            'note' => $extra['note'] ?? null,
            'is_admin_override' => (bool) ($extra['is_admin_override'] ?? false),
            'metadata' => $extra['metadata'] ?? null,
            'occurred_at' => now(),
        ]);
    }

    /**
     * Koreksi manual oleh Admin (mis. memulihkan status keliru atau menandai hilang/pensiun).
     * Wajib menyertakan alasan karena tercatat sebagai jejak audit permanen.
     *
     * @throws InvalidTransitionException
     */
    public function adminOverride(ItemBatch $batch, ItemBatchStatus $target, User $admin, string $reason): ItemBatchEvent
    {
        if (! $admin->isAdmin()) {
            throw InvalidTransitionException::rejected('Hanya Admin yang boleh melakukan koreksi status manual.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw InvalidTransitionException::rejected('Alasan override wajib diisi.');
        }

        return DB::transaction(function () use ($batch, $target, $admin, $reason) {
            $locked = ItemBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $from = ItemBatchStatus::from($locked->status);

            if ($from === $target) {
                throw InvalidTransitionException::rejected("Batch sudah berstatus \"{$target->label()}\".");
            }

            $locked->update([
                'status' => $target->value,
                'status_changed_at' => now(),
            ]);

            return $this->writeEvent($locked, $from, $target, $admin, [
                'input_method' => ScanInputMethod::Manual,
                'station_context' => 'admin_override',
                'note' => $reason,
                'is_admin_override' => true,
            ]);
        });
    }
}
