<?php

namespace App\Notifications;

use App\Models\Pickup;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Memberi tahu unit bahwa alat steril sudah siap diambil atau sedang diantar CSSD.
 */
class ItemsReadyForPickup extends Notification
{
    use Queueable;

    public function __construct(public readonly Pickup $pickup) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $batchCount = $this->pickup->batches()->count();

        return [
            'type' => 'items_ready_for_pickup',
            'title' => 'Alat steril siap distribusi',
            'message' => "Pickup {$this->pickup->pickup_number} ({$batchCount} batch · {$this->pickup->delivery_method->label()}) siap untuk {$this->pickup->unit->name}.",
            'pickup_id' => $this->pickup->id,
            'pickup_number' => $this->pickup->pickup_number,
            'delivery_method' => $this->pickup->delivery_method->value,
            'url' => route('unit.pickups'),
        ];
    }
}
