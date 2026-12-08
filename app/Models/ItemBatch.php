<?php

namespace App\Models;

use App\Enums\BatchType;
use App\Enums\ItemBatchStatus;
use App\Enums\SterilizationMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'public_code', 'batch_type', 'instrument_set_id', 'item_id', 'quantity',
    'status', 'status_changed_at', 'sterilization_method', 'assembled_photo_path',
    'origin_unit_id', 'current_delivery_order_id', 'delivery_order_line_id',
])]
class ItemBatch extends Model
{
    public const STATUS_RETURNED_DIRTY = 'returned_dirty';

    protected function casts(): array
    {
        return [
            'batch_type' => BatchType::class,
            'sterilization_method' => SterilizationMethod::class,
            'status_changed_at' => 'datetime',
        ];
    }

    public function instrumentSet(): BelongsTo
    {
        return $this->belongsTo(InstrumentSet::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function originUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'origin_unit_id');
    }

    public function currentDeliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class, 'current_delivery_order_id');
    }

    public function deliveryOrderLine(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderLine::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ItemBatchEvent::class)
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    public function supersessionsAsOld(): HasMany
    {
        return $this->hasMany(ItemBatchSupersession::class, 'old_item_batch_id');
    }

    public function supersessionsAsNew(): HasMany
    {
        return $this->hasMany(ItemBatchSupersession::class, 'new_item_batch_id');
    }

    public function pickups(): BelongsToMany
    {
        return $this->belongsToMany(Pickup::class, 'item_batch_pickup')
            ->withTimestamps()
            ->latest('dispatched_at');
    }

    public function displayName(): string
    {
        return $this->batch_type === BatchType::Set
            ? ($this->instrumentSet?->name ?? '(set terhapus)')
            : ($this->item?->name ?? '(alat terhapus)');
    }

    public function displayQuantity(): string
    {
        return $this->batch_type === BatchType::Set
            ? '1 set'
            : $this->quantity.' pcs';
    }

    public function statusEnum(): ItemBatchStatus
    {
        return ItemBatchStatus::from($this->status);
    }

    public function statusLabel(): string
    {
        return ItemBatchStatus::tryFrom((string) $this->status)?->label()
            ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNotIn('status', ['superseded', 'lost', 'retired']);
    }

    public function scopeForUnit(Builder $query, int $unitId): void
    {
        $query->where('origin_unit_id', $unitId);
    }
}
