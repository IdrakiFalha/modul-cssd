<?php

namespace App\Enums;

enum PickupStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'Menunggu Konfirmasi Unit',
            self::Confirmed => 'Diterima Unit',
        };
    }

    public function colorClasses(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'bg-amber-50 text-amber-900 ring-amber-300',
            self::Confirmed => 'bg-emerald-50 text-emerald-900 ring-emerald-300',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}
