<?php

namespace App\Enums;

/**
 * Stasiun kerja fisik tempat petugas memindai label QR.
 *
 * Satu stasiun = satu status tujuan. Petugas memilih stasiun tempat ia
 * bekerja lalu memindai, sehingga salah-klik status dapat dicegah.
 */
enum ScanStation: string
{
    case Washing = 'washing';
    case Drying = 'drying';
    case CleanlinessCheck = 'cleanliness_check';
    case CleanlinessPass = 'cleanliness_pass';
    case Rewash = 'rewash';
    case Packaging = 'packaging';
    case Sterilizing = 'sterilizing';
    case SterileCheck = 'sterile_check';
    case StoragePass = 'storage_pass';

    public function label(): string
    {
        return match ($this) {
            self::Washing => 'Pencucian',
            self::Drying => 'Pengeringan',
            self::CleanlinessCheck => 'Cek Kebersihan',
            self::CleanlinessPass => 'Lolos Cek Kebersihan',
            self::Rewash => 'Cuci Ulang (Tidak Bersih)',
            self::Packaging => 'Pengemasan & Pelabelan',
            self::Sterilizing => 'Proses Sterilisasi',
            self::SterileCheck => 'Cek Label Steril',
            self::StoragePass => 'Lolos Cek Steril (Gudang)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Washing => 'Alat kotor mulai dicuci dan didekontaminasi.',
            self::Drying => 'Alat selesai dicuci dan masuk pengeringan.',
            self::CleanlinessCheck => 'Alat kering masuk pemeriksaan kebersihan visual.',
            self::CleanlinessPass => 'Alat bersih, pindah ke zona bersih untuk dikemas.',
            self::Rewash => 'Masih bernoda atau indikator gagal, kembalikan ke pencucian.',
            self::Packaging => 'Alat bersih dirakit, dikemas, dan diberi indikator.',
            self::Sterilizing => 'Kemasan masuk autoclave atau mesin sterilisasi gas.',
            self::SterileCheck => 'Siklus selesai, periksa perubahan warna indikator steril.',
            self::StoragePass => 'Indikator steril lolos, kemasan masuk rak penyimpanan steril.',
        };
    }

    public function targetStatus(): ItemBatchStatus
    {
        return match ($this) {
            self::Washing, self::Rewash => ItemBatchStatus::Washing,
            self::Drying => ItemBatchStatus::Drying,
            self::CleanlinessCheck => ItemBatchStatus::CleanlinessCheckPending,
            self::CleanlinessPass => ItemBatchStatus::CleanPendingPack,
            self::Packaging => ItemBatchStatus::Packing,
            self::Sterilizing => ItemBatchStatus::Sterilizing,
            self::SterileCheck => ItemBatchStatus::SterileCheckPending,
            self::StoragePass => ItemBatchStatus::SterileStored,
        };
    }

    /**
     * Status asal yang sah untuk masuk ke stasiun ini.
     * Dipakai untuk menghitung antrean "Menunggu masuk tahap ini".
     *
     * @return array<int, ItemBatchStatus>
     */
    public function expectedFromStatuses(): array
    {
        return match ($this) {
            self::Washing => [ItemBatchStatus::ReturnedDirty],
            self::Drying => [ItemBatchStatus::Washing],
            self::CleanlinessCheck => [ItemBatchStatus::Drying],
            self::CleanlinessPass => [ItemBatchStatus::CleanlinessCheckPending],
            self::Rewash => [ItemBatchStatus::CleanlinessCheckPending, ItemBatchStatus::SterileCheckPending],
            self::Packaging => [ItemBatchStatus::CleanPendingPack, ItemBatchStatus::SterileCheckPending],
            self::Sterilizing => [ItemBatchStatus::Packing],
            self::SterileCheck => [ItemBatchStatus::Sterilizing],
            self::StoragePass => [ItemBatchStatus::SterileCheckPending],
        };
    }

    public function zone(): ZoneBucket
    {
        return $this->targetStatus()->zone();
    }

    /** @return array<int, self> */
    public static function dirtyZoneStations(): array
    {
        return [
            self::Washing,
            self::Drying,
            self::CleanlinessCheck,
            self::Rewash,
        ];
    }

    /** @return array<int, self> */
    public static function cleanAndSterileStations(): array
    {
        return [
            self::CleanlinessPass,
            self::Packaging,
            self::Sterilizing,
            self::SterileCheck,
            self::StoragePass,
        ];
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}
