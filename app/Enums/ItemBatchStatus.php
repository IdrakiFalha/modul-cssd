<?php

namespace App\Enums;

/**
 * State machine siklus sterilisasi satu batch (satu barcode/QR).
 *
 *   returned_dirty -> washing -> drying -> packing -> sterilizing -> sterile_stored
 *                        ^                    |           |
 *                        +---- cuci ulang ----+           |
 *                                             ^-- kemas ulang (sterilisasi gagal)
 *
 * Status akhir (superseded / lost / retired) tidak punya transisi keluar lewat
 * jalur scan biasa. Koreksi dari status tersebut hanya lewat override Admin.
 *
 * Nilai 'returned_dirty' sengaja dipertahankan persis seperti yang sudah
 * ditulis pendataan Hari 4, supaya baris lama tetap valid.
 */
enum ItemBatchStatus: string
{
    // --- Zona Kotor ---
    case ReturnedDirty = 'returned_dirty';
    case Washing = 'washing';
    case Drying = 'drying';

    // --- Zona Bersih ---
    case Packing = 'packing';
    case Sterilizing = 'sterilizing';

    // --- Zona Steril ---
    case SterileStored = 'sterile_stored';
    case ReadyForPickup = 'ready_for_pickup';
    case InUnit = 'in_unit';
    case InUse = 'in_use';

    // --- Status akhir ---
    case Superseded = 'superseded';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::ReturnedDirty => 'Kotor — Masuk CSSD',
            self::Washing => 'Sedang Dicuci',
            self::Drying => 'Sedang Dikeringkan',
            self::Packing => 'Inspeksi & Pengemasan',
            self::Sterilizing => 'Proses Sterilisasi',
            self::SterileStored => 'Steril — Tersimpan',
            self::ReadyForPickup => 'Siap Diambil / Diantar',
            self::InUnit => 'Diterima Unit',
            self::InUse => 'Sedang Dipakai',
            self::Superseded => 'Barcode Diganti',
            self::Lost => 'Hilang',
            self::Retired => 'Dipensiunkan',
        };
    }

    public function colorClasses(): string
    {
        return match ($this) {
            self::ReturnedDirty => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::Washing => 'bg-orange-50 text-orange-700 ring-orange-200',
            self::Drying => 'bg-yellow-50 text-yellow-700 ring-yellow-200',
            self::Packing => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::Sterilizing => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            self::SterileStored => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::ReadyForPickup => 'bg-teal-50 text-teal-700 ring-teal-200',
            self::InUnit => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
            self::InUse => 'bg-violet-50 text-violet-700 ring-violet-200',
            self::Superseded => 'bg-slate-100 text-slate-500 ring-slate-200',
            self::Lost => 'bg-red-50 text-red-700 ring-red-200',
            self::Retired => 'bg-slate-100 text-slate-500 ring-slate-200',
        };
    }

    public function zone(): ZoneBucket
    {
        return match ($this) {
            self::ReturnedDirty, self::Washing, self::Drying => ZoneBucket::Dirty,
            self::Packing, self::Sterilizing => ZoneBucket::Clean,
            self::SterileStored, self::ReadyForPickup, self::InUnit, self::InUse => ZoneBucket::Sterile,
            self::Superseded, self::Lost, self::Retired => ZoneBucket::Inactive,
        };
    }

    /**
     * Status tujuan yang sah dari status ini lewat jalur scan biasa.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::ReturnedDirty => [self::Washing],
            self::Washing => [self::Drying],
            // Masih ada noda saat inspeksi -> kembali ke pencucian.
            self::Drying => [self::Packing],
            self::Packing => [self::Sterilizing, self::Washing],
            // Indikator sterilisasi gagal -> kemas ulang.
            self::Sterilizing => [self::SterileStored, self::Packing],
            self::SterileStored => [self::ReadyForPickup],
            self::ReadyForPickup => [self::InUnit],
            self::InUnit => [self::InUse, self::ReturnedDirty],
            self::InUse => [self::ReturnedDirty],
            self::Superseded, self::Lost, self::Retired => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** Status akhir: batch tidak lagi beredar. */
    public function isTerminal(): bool
    {
        return $this->zone() === ZoneBucket::Inactive;
    }

    /** @return array<int, string> nilai status yang masih beredar, untuk query. */
    public static function activeValues(): array
    {
        return collect(self::cases())
            ->reject(fn (self $s) => $s->isTerminal())
            ->map(fn (self $s) => $s->value)
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    public static function terminalValues(): array
    {
        return collect(self::cases())
            ->filter(fn (self $s) => $s->isTerminal())
            ->map(fn (self $s) => $s->value)
            ->values()
            ->all();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}
