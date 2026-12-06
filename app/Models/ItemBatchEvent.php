<?php

namespace App\Models;

use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Enums\ScanStation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Jejak audit per batch: alat terakhir ada di mana, jam berapa, dipindai siapa.
 * Append-only — baris yang sudah tertulis tidak boleh diubah atau dihapus,
 * karena inilah bukti saat menelusuri alat yang hilang.
 */
#[Fillable([
    'item_batch_id', 'delivery_order_id', 'from_status', 'to_status', 'actor_user_id',
    'input_method', 'station_context', 'note', 'is_admin_override', 'metadata', 'occurred_at',
])]
class ItemBatchEvent extends Model
{
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new RuntimeException('Jejak audit batch bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new RuntimeException('Jejak audit batch bersifat append-only dan tidak boleh dihapus.');
        });
    }

    protected function casts(): array
    {
        return [
            'from_status' => ItemBatchStatus::class,
            'to_status' => ItemBatchStatus::class,
            'input_method' => ScanInputMethod::class,
            'is_admin_override' => 'boolean',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function itemBatch(): BelongsTo
    {
        return $this->belongsTo(ItemBatch::class);
    }

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function actorName(): string
    {
        return $this->actor?->name ?? 'Sistem';
    }

    /** Nama stasiun bila event ini berasal dari scan; null untuk event non-stasiun. */
    public function stationLabel(): ?string
    {
        return $this->station_context
            ? (ScanStation::tryFrom($this->station_context)?->label() ?? $this->station_context)
            : null;
    }
}
