<?php

namespace App\Services;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryOrderStatus;
use App\Enums\ItemBatchStatus;
use App\Enums\PickupStatus;
use App\Enums\ScanInputMethod;
use App\Exceptions\InvalidTransitionException;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderEvent;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\Pickup;
use App\Models\User;
use App\Notifications\ItemsReadyForPickup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class PickupService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly ItemBatchTransitionService $transitions,
    ) {}

    /**
     * CSSD mendistribusikan satu atau lebih batch steril ke unit pemiliknya.
     *
     * @param  array<int, int>  $batchIds
     *
     * @throws InvalidTransitionException
     */
    public function dispatch(
        int $unitId,
        array $batchIds,
        DeliveryMethod $method,
        User $actor,
        ?string $notes = null,
    ): Pickup {
        $ids = collect($batchIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            throw InvalidTransitionException::rejected('Pilih minimal satu batch steril untuk didistribusikan.');
        }

        return DB::transaction(function () use ($unitId, $ids, $method, $actor, $notes) {
            $batches = ItemBatch::query()
                ->whereIn('id', $ids->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($batches->count() !== $ids->count()) {
                throw InvalidTransitionException::rejected('Sebagian batch tidak ditemukan.');
            }

            foreach ($batches as $batch) {
                if ($batch->origin_unit_id !== $unitId) {
                    throw InvalidTransitionException::rejected(
                        "Batch {$batch->public_code} bukan milik unit yang dipilih."
                    );
                }

                $current = ItemBatchStatus::from($batch->status);

                if ($current !== ItemBatchStatus::SterileStored) {
                    throw InvalidTransitionException::rejected(
                        "Batch {$batch->public_code} berstatus \"{$current->label()}\", belum siap didistribusikan."
                    );
                }
            }

            $now = now();

            $pickup = Pickup::create([
                'pickup_number' => $this->numbers->pickup(),
                'unit_id' => $unitId,
                'delivery_method' => $method,
                'status' => PickupStatus::PendingConfirmation,
                'dispatched_by_user_id' => $actor->id,
                'dispatched_at' => $now,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            $pickup->batches()->attach($batches->pluck('id')->all());

            foreach ($batches as $batch) {
                $batch->update([
                    'status' => ItemBatchStatus::ReadyForPickup->value,
                    'status_changed_at' => $now,
                ]);

                $this->transitions->writeEvent($batch, ItemBatchStatus::SterileStored, ItemBatchStatus::ReadyForPickup, $actor, [
                    'input_method' => ScanInputMethod::Manual,
                    'station_context' => 'distribution',
                    'note' => "Distribusi {$pickup->pickup_number} ({$method->label()})",
                    'metadata' => ['pickup_id' => $pickup->id, 'pickup_number' => $pickup->pickup_number],
                ]);
            }

            $this->syncOrdersForBatches($batches, $actor);
            $this->notifyUnit($pickup);

            return $pickup->refresh();
        });
    }

    /**
     * Unit mengonfirmasi bahwa alat dari pickup sudah diterima di ruangan.
     *
     * @throws InvalidTransitionException
     */
    public function confirmReceipt(Pickup $pickup, User $actor, ?string $receiverName = null): Pickup
    {
        return DB::transaction(function () use ($pickup, $actor, $receiverName) {
            $locked = Pickup::query()->whereKey($pickup->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PickupStatus::PendingConfirmation) {
                throw InvalidTransitionException::rejected('Pickup ini sudah dikonfirmasi sebelumnya.');
            }

            $now = now();

            $locked->update([
                'status' => PickupStatus::Confirmed,
                'confirmed_by_user_id' => $actor->id,
                'confirmed_at' => $now,
                'receiver_name' => $receiverName !== null && trim($receiverName) !== ''
                    ? trim($receiverName)
                    : $actor->name,
            ]);

            $batches = $locked->batches()->orderBy('item_batches.id')->lockForUpdate()->get();

            foreach ($batches as $batch) {
                if ($batch->status !== ItemBatchStatus::ReadyForPickup->value) {
                    continue;
                }

                $batch->update([
                    'status' => ItemBatchStatus::InUnit->value,
                    'status_changed_at' => $now,
                ]);

                $this->transitions->writeEvent($batch, ItemBatchStatus::ReadyForPickup, ItemBatchStatus::InUnit, $actor, [
                    'input_method' => ScanInputMethod::Manual,
                    'station_context' => 'unit_receipt',
                    'note' => "Diterima unit pada {$locked->pickup_number}",
                    'metadata' => ['pickup_id' => $locked->id, 'pickup_number' => $locked->pickup_number],
                ]);
            }

            $this->syncOrdersForBatches($batches, $actor);

            return $locked->refresh();
        });
    }

    /**
     * Unit menandai batch yang sudah diterima sebagai "Sedang Dipakai".
     *
     * @throws InvalidTransitionException
     */
    public function markInUse(ItemBatch $batch, User $actor, ?string $note = null): ItemBatchEvent
    {
        return DB::transaction(function () use ($batch, $actor, $note) {
            $locked = ItemBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $from = ItemBatchStatus::from($locked->status);

            if ($from !== ItemBatchStatus::InUnit) {
                throw InvalidTransitionException::rejected(
                    "Hanya alat berstatus \"Diterima Unit\" yang bisa ditandai Sedang Dipakai (saat ini: \"{$from->label()}\")."
                );
            }

            $locked->update([
                'status' => ItemBatchStatus::InUse->value,
                'status_changed_at' => now(),
            ]);

            return $this->transitions->writeEvent($locked, $from, ItemBatchStatus::InUse, $actor, [
                'input_method' => ScanInputMethod::Manual,
                'station_context' => 'unit_in_use',
                'note' => $note !== null && trim($note) !== '' ? trim($note) : 'Ditandai sedang dipakai di unit.',
            ]);
        });
    }

    private function notifyUnit(Pickup $pickup): void
    {
        $pickup->loadMissing('unit');

        $recipients = User::active()
            ->where('unit_id', $pickup->unit_id)
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ItemsReadyForPickup($pickup));
        }
    }

    /** @param  Collection<int, ItemBatch>  $batches */
    private function syncOrdersForBatches($batches, User $actor): void
    {
        $orderIds = $batches->pluck('current_delivery_order_id')->filter()->unique();

        foreach ($orderIds as $orderId) {
            $order = DeliveryOrder::query()->whereKey($orderId)->lockForUpdate()->first();

            if (! $order || ! $order->status->isOpen()) {
                continue;
            }

            $activeStatuses = $order->itemBatches()
                ->whereNotIn('status', ItemBatchStatus::terminalValues())
                ->pluck('status');

            if ($activeStatuses->isEmpty()) {
                continue;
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

            $target = $allReceived
                ? DeliveryOrderStatus::Completed
                : ($allReadyOrDone ? DeliveryOrderStatus::ReadyForDistribution : null);

            if ($target && $order->status !== $target) {
                $from = $order->status;
                $order->update(['status' => $target]);

                DeliveryOrderEvent::create([
                    'delivery_order_id' => $order->id,
                    'from_status' => $from,
                    'to_status' => $target,
                    'actor_user_id' => $actor->id,
                    'note' => $target === DeliveryOrderStatus::Completed
                        ? 'Seluruh alat pada order telah diterima unit.'
                        : 'Seluruh alat siap didistribusikan ke unit.',
                    'occurred_at' => now(),
                ]);
            }
        }
    }
}
