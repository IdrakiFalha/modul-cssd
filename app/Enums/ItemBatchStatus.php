<?php

namespace App\Enums;

/**
 * State machine siklus sterilisasi satu batch (satu barcode/QR).
 * Status akhir (superseded/lost/retired) hanya bisa dikoreksi lewat override Admin.
 */
enum ItemBatchStatus: string
{
    case ReturnedDirty = 'returned_dirty';
    case Washing = 'washing';
    case Drying = 'drying';

    case Packing = 'packing';
    case Sterilizing = 'sterilizing';

    case SterileStored = 'sterile_stored';
    case ReadyForPickup = 'ready_for_pickup';
    case InUnit = 'in_unit';
    case InUse = 'in_use';

    case Superseded = 'superseded';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::ReturnedDirty => 'Kotor (Masuk CSSD)',
            self::Washing => 'Sedang Dicuci',
            self::Drying => 'Sedang Dikeringkan',
            self::Packing => 'Inspeksi & Pengemasan',
            self::Sterilizing => 'Proses Sterilisasi',
            self::SterileStored => 'Steril (Tersimpan)',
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
            self::ReturnedDirty, self::Washing, self::Drying => 'bg-amber-50 text-amber-900 ring-amber-300',
            self::Packing, self::Sterilizing => 'bg-sky-50 text-sky-900 ring-sky-300',
            self::SterileStored, self::ReadyForPickup => 'bg-teal-50 text-teal-900 ring-teal-300',
            self::InUnit, self::InUse => 'bg-emerald-50 text-emerald-900 ring-emerald-300',
            self::Lost => 'bg-red-50 text-red-800 ring-red-300',
            self::Superseded, self::Retired => 'bg-slate-100 text-slate-700 ring-slate-300',
        };
    }

    public function flowStage(): string
    {
        return match ($this) {
            self::ReturnedDirty, self::Washing, self::Drying => 'dirty',
            self::Packing, self::Sterilizing => 'clean',
            self::SterileStored, self::ReadyForPickup => 'sterile',
            self::InUnit, self::InUse => 'unit',
            self::Superseded, self::Lost, self::Retired => 'inactive',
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
