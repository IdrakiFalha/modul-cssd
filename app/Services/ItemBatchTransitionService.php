<?php

namespace App\Services;

use App\Enums\DeliveryOrderStatus;
use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Enums\ScanStation;
use App\Exceptions\InvalidTransitionException;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderEvent;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\ItemBatchSupersession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mengubah status batch lewat scan, aksi tahap CSSD,
 * atau koreksi manual Admin.
 *
 * Jaminan:
 *  - Atomik: update status + tulis event + sinkron status order dalam satu DB::transaction().
 *  - Aman bersamaan: baris batch dikunci (lockForUpdate) sebelum status dibaca.
 *  - Idempotent: scan ganda di stasiun yang sama tidak membuat event ganda.
 */
class ItemBatchTransitionService
{
    /**
     * Memproses satu scan label di sebuah stasiun.
     *
     * Mengembalikan event perpindahan. Bila scan ini ganda (batch sudah berada di status
     * tujuan stasiun), yang dikembalikan adalah event asli dan $event->wasRecentlyCreated
     * bernilai false (tidak ada baris baru yang ditulis).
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

            $event = $this->writeEvent($batch, $from, $target, $actor, [
                'input_method' => $method,
                'station_context' => $station->value,
            ]);

            $this->syncOrderStatus($batch, $actor);

            return $event;
        });
    }

    /**
     * Memindahkan status batch secara sah dari halaman detail batch (mis. hasil
     * cek kualitas: Kemas Ulang atau Cuci Ulang).
     *
     * @throws InvalidTransitionException
     */
    public function transition(
        ItemBatch $batch,
        ItemBatchStatus $target,
        User $actor,
        ScanInputMethod $method = ScanInputMethod::Manual,
        ?string $stationContext = null,
        ?string $note = null,
    ): ItemBatchEvent {
        return DB::transaction(function () use ($batch, $target, $actor, $method, $stationContext, $note) {
            $locked = ItemBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $from = ItemBatchStatus::from($locked->status);

            if ($from === $target) {
                throw InvalidTransitionException::rejected("Batch sudah berstatus \"{$target->label()}\".");
            }

            if ($from->isTerminal()) {
                $replacement = $from === ItemBatchStatus::Superseded
                    ? ItemBatchSupersession::with('newBatch')->where('old_item_batch_id', $locked->id)->first()?->newBatch?->public_code
                    : null;

                throw InvalidTransitionException::inactive($from, $replacement);
            }

            if (! $from->canTransitionTo($target)) {
                throw InvalidTransitionException::rejected(
                    "Tidak dapat memindahkan dari \"{$from->label()}\" ke \"{$target->label()}\"."
                );
            }

            $locked->update([
                'status' => $target->value,
                'status_changed_at' => now(),
            ]);

            $event = $this->writeEvent($locked, $from, $target, $actor, [
                'input_method' => $method,
                'station_context' => $stationContext,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            ]);

            $this->syncOrderStatus($locked, $actor);

            return $event;
        });
    }

    /**
     * Mencatat event awal saat batch baru dibuat pada pendataan CSSD.
     */
    public function recordCreation(
        ItemBatch $batch,
        User $actor,
        string $note = 'Didata saat penerimaan alat kotor.',
    ): ItemBatchEvent {
        return $this->writeEvent($batch, null, ItemBatchStatus::from($batch->status), $actor, [
            'input_method' => ScanInputMethod::Manual,
            'station_context' => 'intake',
            'note' => $note,
        ]);
    }

    /**
     * Menulis satu baris jejak audit. Dipakai juga oleh BarcodeReplacementService dan PickupService.
     *
     * @param  array{input_method?: ScanInputMethod, station_context?: ?string, note?: ?string, is_admin_override?: bool, metadata?: ?array}  $extra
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

            $event = $this->writeEvent($locked, $from, $target, $admin, [
                'input_method' => ScanInputMethod::Manual,
                'station_context' => 'admin_override',
                'note' => $reason,
                'is_admin_override' => true,
            ]);

            $this->syncOrderStatus($locked, $admin);

            return $event;
        });
    }

    /**
     * Menyelaraskan status DeliveryOrder induk dengan progres batch aktif di dalamnya.
     */
    private function syncOrderStatus(ItemBatch $batch, User $actor): void
    {
        if (! $batch->current_delivery_order_id) {
            return;
        }

        $order = DeliveryOrder::query()->whereKey($batch->current_delivery_order_id)->lockForUpdate()->first();

        if (! $order || ! $order->status->isOpen()) {
            return;
        }

        $activeStatuses = $order->itemBatches()
            ->whereNotIn('status', ItemBatchStatus::terminalValues())
            ->pluck('status');

        if ($activeStatuses->isEmpty()) {
            return;
        }

        $allReceived = $activeStatuses->every(fn (string $s) => in_array($s, [
            ItemBatchStatus::InUnit->value,
            ItemBatchStatus::InUse->value,
        ], true));

        $allReadyOrDone = $activeStatuses->every(fn (string $s) => in_array($s, [
            ItemBatchStatus::SterileStored->value,
            ItemBatchStatus::ReadyForPickup->value,
            ItemBatchStatus::InUnit->value,
            ItemBatchStatus::InUse->value,
        ], true));

        $anyStarted = $activeStatuses->contains(
            fn (string $s) => $s !== ItemBatchStatus::ReturnedDirty->value
        );

        $target = match (true) {
            $allReceived => DeliveryOrderStatus::Completed,
            $allReadyOrDone => DeliveryOrderStatus::ReadyForDistribution,
            $anyStarted => DeliveryOrderStatus::Processing,
            default => null,
        };

        if (! $target || $order->status === $target) {
            return;
        }

        $from = $order->status;
        $order->update(['status' => $target]);

        $note = match ($target) {
            DeliveryOrderStatus::Completed => 'Seluruh alat pada order telah diterima unit.',
            DeliveryOrderStatus::ReadyForDistribution => 'Seluruh alat selesai disterilkan dan siap didistribusikan.',
            DeliveryOrderStatus::Processing => 'Alat mulai diproses di CSSD.',
            default => null,
        };

        DeliveryOrderEvent::create([
            'delivery_order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $target,
            'actor_user_id' => $actor->id,
            'note' => $note,
            'occurred_at' => now(),
        ]);
    }
}
