<?php

namespace App\Enums;

/**
 * Stasiun kerja fisik tempat petugas memindai label QR.
 *
 * Satu stasiun = satu status tujuan. Petugas tidak memilih status secara
 * manual; cukup memilih stasiun tempat ia berdiri lalu memindai. Dengan begitu
 * salah-klik status tidak mungkin terjadi.
 */
enum ScanStation: string
{
    case Washing = 'washing';
    case Drying = 'drying';
    case Packing = 'packing';
    case Sterilizer = 'sterilizer';
    case SterileStorage = 'sterile_storage';

    public function label(): string
    {
        return match ($this) {
            self::Washing => 'Pencucian',
            self::Drying => 'Pengeringan',
            self::Packing => 'Inspeksi & Pengemasan',
            self::Sterilizer => 'Mesin Sterilisasi',
            self::SterileStorage => 'Penyimpanan Steril',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Washing => 'Alat kotor mulai dicuci / didekontaminasi.',
            self::Drying => 'Alat selesai dicuci dan masuk pengeringan.',
            self::Packing => 'Alat kering diperiksa, dirakit, dan dikemas.',
            self::Sterilizer => 'Kemasan dimasukkan ke autoclave atau mesin gas.',
            self::SterileStorage => 'Siklus sterilisasi lolos, kemasan masuk rak steril.',
        };
    }

    public function targetStatus(): ItemBatchStatus
    {
        return match ($this) {
            self::Washing => ItemBatchStatus::Washing,
            self::Drying => ItemBatchStatus::Drying,
            self::Packing => ItemBatchStatus::Packing,
            self::Sterilizer => ItemBatchStatus::Sterilizing,
            self::SterileStorage => ItemBatchStatus::SterileStored,
        };
    }

    public function zone(): ZoneBucket
    {
        return $this->targetStatus()->zone();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}
