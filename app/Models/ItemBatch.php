<?php

namespace App\Models;

use App\Enums\BatchType;
use App\Enums\SterilizationMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_RETURNED_DIRTY => 'Kotor — Masuk CSSD',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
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
