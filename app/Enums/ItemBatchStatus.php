<?php

namespace App\Enums;

/**
 * State machine siklus sterilisasi satu batch (satu barcode/QR).
 * Status akhir (superseded/lost/retired) hanya bisa dikoreksi lewat override Admin.
 */
enum ItemBatchStatus: string
{
    // Zona kotor
    case ReturnedDirty = 'returned_dirty';
    case Washing = 'washing';
    case Drying = 'drying';
    case CleanlinessCheckPending = 'cleanliness_check_pending';

    // Zona bersih
    case CleanPendingPack = 'clean_pending_pack';
    case Packing = 'packing';
    case Sterilizing = 'sterilizing';
    case SterileCheckPending = 'sterile_check_pending';

    // Zona steril & distribusi
    case SterileStored = 'sterile_stored';
    case ReadyForPickup = 'ready_for_pickup';

    // Unit layanan
    case InUnit = 'in_unit';
    case InUse = 'in_use';

    // Status akhir (tidak lagi beredar)
    case Superseded = 'superseded';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::ReturnedDirty => 'Kotor (Masuk CSSD)',
            self::Washing => 'Sedang Dicuci',
            self::Drying => 'Sedang Dikeringkan',
            self::CleanlinessCheckPending => 'Cek Kebersihan',
            self::CleanPendingPack => 'Siap Kemas',
            self::Packing => 'Pengemasan & Pelabelan',
            self::Sterilizing => 'Proses Sterilisasi',
            self::SterileCheckPending => 'Cek Label Steril',
            self::SterileStored => 'Tersimpan Steril',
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
            self::ReturnedDirty,
            self::Washing,
            self::Drying,
            self::CleanlinessCheckPending => 'bg-amber-50 text-amber-900 ring-amber-300',

            self::CleanPendingPack,
            self::Packing,
            self::Sterilizing,
            self::SterileCheckPending => 'bg-sky-50 text-sky-900 ring-sky-300',

            self::SterileStored,
            self::ReadyForPickup => 'bg-teal-50 text-teal-900 ring-teal-300',

            self::InUnit,
            self::InUse => 'bg-emerald-50 text-emerald-900 ring-emerald-300',

            self::Lost => 'bg-red-50 text-red-800 ring-red-300',

            self::Superseded,
            self::Retired => 'bg-slate-100 text-slate-700 ring-slate-300',
        };
    }

    public function flowStage(): string
    {
        return match ($this) {
            self::ReturnedDirty,
            self::Washing,
            self::Drying,
            self::CleanlinessCheckPending => 'dirty',

            self::CleanPendingPack,
            self::Packing,
            self::Sterilizing,
            self::SterileCheckPending => 'clean',

            self::SterileStored,
            self::ReadyForPickup => 'sterile',

            self::InUnit,
            self::InUse => 'unit',

            self::Superseded,
            self::Lost,
            self::Retired => 'inactive',
        };
    }

    public function zone(): ZoneBucket
    {
        return match ($this) {
            self::ReturnedDirty,
            self::Washing,
            self::Drying,
            self::CleanlinessCheckPending => ZoneBucket::Dirty,

            self::CleanPendingPack,
            self::Packing,
            self::Sterilizing,
            self::SterileCheckPending => ZoneBucket::Clean,

            self::SterileStored,
            self::ReadyForPickup,
            self::InUnit,
            self::InUse => ZoneBucket::Sterile,

            self::Superseded,
            self::Lost,
            self::Retired => ZoneBucket::Inactive,
        };
    }

    /**
     * Status tujuan yang sah dari status ini lewat jalur operasional biasa.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::ReturnedDirty => [self::Washing],
            self::Washing => [self::Drying],
            self::Drying => [self::CleanlinessCheckPending],
            // Lolos cek kebersihan -> Siap Kemas; gagal/masih bernoda -> cuci ulang.
            self::CleanlinessCheckPending => [self::CleanPendingPack, self::Washing],
            self::CleanPendingPack => [self::Packing],
            self::Packing => [self::Sterilizing],
            self::Sterilizing => [self::SterileCheckPending],
            // Lolos indikator steril -> Gudang; gagal -> kemas ulang atau cuci ulang.
            self::SterileCheckPending => [self::SterileStored, self::Packing, self::Washing],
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

    public function isActive(): bool
    {
        return ! $this->isTerminal();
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
