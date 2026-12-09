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
            self::Dirty => 'bg-amber-50 text-amber-900 ring-amber-300',
            self::Clean => 'bg-sky-50 text-sky-900 ring-sky-300',
            self::Sterile => 'bg-teal-50 text-teal-900 ring-teal-300',
            self::Inactive => 'bg-slate-100 text-slate-700 ring-slate-300',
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
