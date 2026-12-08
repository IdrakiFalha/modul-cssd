<?php

namespace App\Models;

use App\Enums\DeliveryMethod;
use App\Enums\PickupStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'pickup_number', 'unit_id', 'delivery_method', 'status',
    'dispatched_by_user_id', 'dispatched_at',
    'confirmed_by_user_id', 'confirmed_at', 'receiver_name', 'notes',
])]
class Pickup extends Model
{
    protected function casts(): array
    {
        return [
            'delivery_method' => DeliveryMethod::class,
            'status' => PickupStatus::class,
            'dispatched_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function dispatchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by_user_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(ItemBatch::class, 'item_batch_pickup')
            ->withTimestamps();
    }

    public function scopeForUnit(Builder $query, int $unitId): void
    {
        $query->where('unit_id', $unitId);
    }

    public function scopePendingConfirmation(Builder $query): void
    {
        $query->where('status', PickupStatus::PendingConfirmation);
    }
}
