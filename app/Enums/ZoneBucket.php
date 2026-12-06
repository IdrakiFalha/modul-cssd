<?php

namespace App\Enums;

/**
 * Pengelompokan status alat menurut zona fisik CSSD.
 *
 * Alur satu arah: Kotor -> Bersih -> Steril. Dipakai untuk ringkasan
 * dashboard ("berapa batch di Zona Kotor sekarang") dan pewarnaan pill.
 */
enum ZoneBucket: string
{
    case Dirty = 'dirty';
    case Clean = 'clean';
    case Sterile = 'sterile';

    /** Batch sudah tidak beredar (diganti barcode, hilang, atau dihapusbukukan). */
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Dirty => 'Zona Kotor',
            self::Clean => 'Zona Bersih',
            self::Sterile => 'Zona Steril',
            self::Inactive => 'Tidak Aktif',
        };
    }

    public function colorClasses(): string
    {
        return match ($this) {
            self::Dirty => 'bg-red-50 text-red-700 ring-red-200',
            self::Clean => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::Sterile => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Inactive => 'bg-slate-100 text-slate-500 ring-slate-200',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $z) => [$z->value => $z->label()])
            ->all();
    }
}
