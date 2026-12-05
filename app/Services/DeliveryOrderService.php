<?php

namespace App\Services;

use App\Enums\DeliveryOrderStatus;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeliveryOrderService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
    ) {}

    /**
     * Unit membuat tiket pengiriman alat kotor ke CSSD.
     *
     * @param  array{courier_name: string, sent_at: string|\DateTimeInterface, box_count: int, notes?: ?string}  $attributes
     */
    public function create(User $submitter, array $attributes): DeliveryOrder
    {
        return DB::transaction(function () use ($submitter, $attributes) {
            $order = DeliveryOrder::create([
                'order_number' => $this->numbers->deliveryOrder(),
                'origin_unit_id' => $submitter->unit_id,
                'submitted_by_user_id' => $submitter->id,
                'courier_name' => $attributes['courier_name'],
                'sent_at' => $attributes['sent_at'],
                'box_count' => $attributes['box_count'],
                'notes' => $attributes['notes'] ?? null,
                'status' => DeliveryOrderStatus::PendingCssdIntake,
            ]);

            $this->recordEvent(
                $order,
                null,
                DeliveryOrderStatus::PendingCssdIntake,
                $submitter,
                'Order dibuat oleh unit.',
            );

            return $order;
        });
    }

    public function cancel(DeliveryOrder $order, User $actor, string $reason): DeliveryOrder
    {
        return DB::transaction(function () use ($order, $actor, $reason) {
            $from = $order->status;
            $order->update(['status' => DeliveryOrderStatus::Cancelled]);
            $this->recordEvent($order, $from, DeliveryOrderStatus::Cancelled, $actor, $reason);

            return $order->refresh();
        });
    }

    private function recordEvent(
        DeliveryOrder $order,
        ?DeliveryOrderStatus $from,
        DeliveryOrderStatus $to,
        ?User $actor,
        ?string $note,
    ): void {
        DeliveryOrderEvent::create([
            'delivery_order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor?->id,
            'note' => $note,
            'occurred_at' => now(),
        ]);
    }
}
