<?php

namespace App\Enums;

enum DeliveryOrderStatus: string
{
    /** Unit sudah kirim, CSSD belum melakukan pendataan fisik. */
    case PendingCssdIntake = 'pending_cssd_intake';

    /** CSSD sudah mendata isi kiriman; rincian alat mulai terlihat oleh unit. */
    case IntakeRecorded = 'intake_recorded';

    /** Alat sedang diproses di zona kotor/bersih. */
    case Processing = 'processing';

    /** Seluruh alat pada order ini sudah selesai dicuci/disterilkan CSSD dan siap didistribusikan. */
    case ReadyForDistribution = 'ready_for_distribution';

    /** Seluruh alat pada order ini sudah diterima kembali oleh unit. */
    case Completed = 'completed';

    /** Ada alat pada order ini yang dinyatakan hilang/rusak dan perlu tindak lanjut. */
    case HasIssue = 'has_issue';

    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingCssdIntake => 'Menunggu Pendataan CSSD',
            self::IntakeRecorded => 'Sudah Didata',
            self::Processing => 'Sedang Diproses',
            self::ReadyForDistribution => 'Selesai Diproses (Siap Distribusi)',
            self::Completed => 'Selesai',
            self::HasIssue => 'Ada Kendala (Hilang/Rusak)',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function colorClasses(): string
    {
        return match ($this) {
            self::PendingCssdIntake => 'bg-amber-50 text-amber-900 ring-amber-300',
            self::IntakeRecorded, self::Processing => 'bg-sky-50 text-sky-900 ring-sky-300',
            self::ReadyForDistribution => 'bg-teal-50 text-teal-900 ring-teal-300',
            self::Completed => 'bg-emerald-50 text-emerald-900 ring-emerald-300',
            self::HasIssue => 'bg-red-50 text-red-800 ring-red-300',
            self::Cancelled => 'bg-slate-100 text-slate-700 ring-slate-300',
        };
    }

    /** Rincian alat baru boleh dilihat unit setelah CSSD selesai mendata. */
    public function detailVisibleToUnit(): bool
    {
        return $this !== self::PendingCssdIntake && $this !== self::Cancelled;
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}
