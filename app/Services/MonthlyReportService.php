<?php

namespace App\Services;

use App\Enums\CycleResult;
use App\Enums\DeliveryOrderStatus;
use App\Enums\PackageStatus;
use App\Enums\SterilizationMethod;
use App\Models\DeliveryOrder;
use App\Models\PackageEvent;
use App\Models\Pickup;
use App\Models\SterilizationCycle;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekap bulanan CSSD: semua angka dihitung dari jejak audit yang sudah ada
 * (package_events, sterilization_cycles, pickups, delivery_orders). Tidak ada
 * tabel baru — rekap bulan lalu selalu bisa dihitung ulang dan hasilnya sama.
 *
 * Arti tiap angka (dipakai juga untuk teks keterangan di halaman):
 *  - Paket didata      : paket baru dibuat saat pendataan CSSD (event pertama → Zona Kotor).
 *  - Lolos steril      : paket yang lolos cek label steril dan masuk gudang.
 *  - Recall            : paket ditarik karena siklus mesinnya gagal indikator.
 *  - Kedaluwarsa       : paket di gudang yang lewat ED lalu disterilkan ulang.
 *  - Diserahkan        : paket yang diantar ke unit (nomor serah terima PU-…).
 *  - Hilang / rusak    : paket yang ditutup dengan status Hilang / Tidak Dipakai Lagi.
 *  - Waktu proses      : dari paket didata sampai lolos steril masuk gudang.
 */
class MonthlyReportService
{
    public const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function monthLabel(CarbonImmutable $month): string
    {
        return self::MONTHS[$month->month].' '.$month->year;
    }

    /**
     * @return array{
     *   month: CarbonImmutable, label: string,
     *   orders: array{total: int, cito: int, completed: int, cancelled: int},
     *   packages: array{intake: int, sterile: int, recalled: int, expired: int, delivered: int, lost: int, retired: int},
     *   pickups: array{total: int, confirmed: int, avg_confirm_minutes: ?int},
     *   turnaround: array{count: int, avg_hours: ?float, median_hours: ?float},
     *   cycles: array{total: int, passed: int, failed: int, running: int, by_method: array<int, array{method: string, total: int, passed: int, failed: int, packages: int}>},
     *   units: array<int, array{unit: string, orders: int, cito: int, intake: int, delivered: int, lost: int}>,
     * }
     */
    public function build(CarbonImmutable $month): array
    {
        $from = $month->startOfMonth();
        $to = $month->endOfMonth();

        return [
            'month' => $from,
            'label' => self::monthLabel($from),
            'orders' => $this->orders($from, $to),
            'packages' => [
                'intake' => $this->intakeEvents($from, $to)->count(),
                'sterile' => $this->events($from, $to)->where('to_status', PackageStatus::InStorage)->count(),
                'recalled' => $this->events($from, $to)->where('station_context', 'Recall Siklus Gagal')->count(),
                'expired' => $this->events($from, $to)->where('station_context', 'Kedaluwarsa Steril')->count(),
                'delivered' => $this->deliveredPackages($from, $to)->count(),
                'lost' => $this->events($from, $to)->where('to_status', PackageStatus::Lost)->count(),
                'retired' => $this->events($from, $to)->where('to_status', PackageStatus::Retired)->count(),
            ],
            'pickups' => $this->pickups($from, $to),
            'turnaround' => $this->turnaround($from, $to),
            'cycles' => $this->cycles($from, $to),
            'units' => $this->perUnit($from, $to),
        ];
    }

    private function events(CarbonImmutable $from, CarbonImmutable $to)
    {
        return PackageEvent::query()->whereBetween('occurred_at', [$from, $to]);
    }

    /** Event pertama setiap paket baru yang dibuat lewat pendataan CSSD. */
    private function intakeEvents(CarbonImmutable $from, CarbonImmutable $to)
    {
        return $this->events($from, $to)
            ->whereNull('from_status')
            ->where('to_status', PackageStatus::ReturnedDirty);
    }

    /** @return array{total: int, cito: int, completed: int, cancelled: int} */
    private function orders(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = DeliveryOrder::query()->whereBetween('created_at', [$from, $to]);

        return [
            'total' => (clone $orders)->count(),
            'cito' => (clone $orders)->where('is_cito', true)->count(),
            'completed' => (clone $orders)->where('status', DeliveryOrderStatus::Completed)->count(),
            'cancelled' => (clone $orders)->where('status', DeliveryOrderStatus::Cancelled)->count(),
        ];
    }

    /** Baris pickup_items untuk serah terima yang diantar bulan ini. */
    private function deliveredPackages(CarbonImmutable $from, CarbonImmutable $to)
    {
        return DB::table('pickup_items')
            ->join('pickups', 'pickups.id', '=', 'pickup_items.pickup_id')
            ->whereBetween('pickups.dispatched_at', [$from, $to]);
    }

    /** @return array{total: int, confirmed: int, avg_confirm_minutes: ?int} */
    private function pickups(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $pickups = Pickup::query()->whereBetween('dispatched_at', [$from, $to])->get(['dispatched_at', 'confirmed_at']);
        $confirmed = $pickups->whereNotNull('confirmed_at');
        $minutes = $confirmed->map(fn (Pickup $p) => $p->dispatched_at->diffInMinutes($p->confirmed_at));

        return [
            'total' => $pickups->count(),
            'confirmed' => $confirmed->count(),
            'avg_confirm_minutes' => $minutes->isEmpty() ? null : (int) round($minutes->avg()),
        ];
    }

    /**
     * Lama proses per paket: dari didata (event pertama) sampai lolos steril
     * masuk gudang, untuk paket yang masuk gudang pada bulan ini.
     *
     * @return array{count: int, avg_hours: ?float, median_hours: ?float}
     */
    private function turnaround(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $stored = $this->events($from, $to)
            ->where('to_status', PackageStatus::InStorage)
            ->get(['package_id', 'occurred_at']);

        if ($stored->isEmpty()) {
            return ['count' => 0, 'avg_hours' => null, 'median_hours' => null];
        }

        $created = PackageEvent::query()
            ->whereIn('package_id', $stored->pluck('package_id')->unique())
            ->whereNull('from_status')
            ->pluck('occurred_at', 'package_id');

        $hours = $stored
            ->filter(fn (PackageEvent $e) => isset($created[$e->package_id]))
            ->map(fn (PackageEvent $e) => $created[$e->package_id]->diffInMinutes($e->occurred_at) / 60)
            ->filter(fn (float $h) => $h >= 0)
            ->sort()
            ->values();

        return [
            'count' => $hours->count(),
            'avg_hours' => $hours->isEmpty() ? null : round($hours->avg(), 1),
            'median_hours' => $hours->isEmpty() ? null : round($this->median($hours), 1),
        ];
    }

    private function median(Collection $sorted): float
    {
        $n = $sorted->count();
        $mid = intdiv($n, 2);

        return $n % 2 ? $sorted[$mid] : ($sorted[$mid - 1] + $sorted[$mid]) / 2;
    }

    /** @return array{total: int, passed: int, failed: int, running: int, by_method: array} */
    private function cycles(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $cycles = SterilizationCycle::query()
            ->whereBetween('started_at', [$from, $to])
            ->withCount('packages')
            ->get(['id', 'method', 'result']);

        $byMethod = [];
        foreach (SterilizationMethod::cases() as $method) {
            $group = $cycles->where('method', $method);
            if ($group->isEmpty()) {
                continue;
            }
            $byMethod[] = [
                'method' => $method->label(),
                'total' => $group->count(),
                'passed' => $group->where('result', CycleResult::Passed)->count(),
                'failed' => $group->where('result', CycleResult::Failed)->count(),
                'packages' => (int) $group->sum('packages_count'),
            ];
        }

        return [
            'total' => $cycles->count(),
            'passed' => $cycles->where('result', CycleResult::Passed)->count(),
            'failed' => $cycles->where('result', CycleResult::Failed)->count(),
            'running' => $cycles->where('result', CycleResult::Running)->count(),
            'by_method' => $byMethod,
        ];
    }

    /** @return array<int, array{unit: string, orders: int, cito: int, intake: int, delivered: int, lost: int}> */
    private function perUnit(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = DeliveryOrder::query()->whereBetween('created_at', [$from, $to])
            ->selectRaw('origin_unit_id, count(*) as total, sum(case when is_cito then 1 else 0 end) as cito')
            ->groupBy('origin_unit_id')->get()->keyBy('origin_unit_id');

        $byOriginUnit = fn ($query) => $query
            ->join('packages', 'packages.id', '=', 'package_events.package_id')
            ->selectRaw('packages.origin_unit_id as unit_id, count(*) as total')
            ->groupBy('packages.origin_unit_id')
            ->pluck('total', 'unit_id');

        $intake = $byOriginUnit($this->intakeEvents($from, $to));
        $lost = $byOriginUnit($this->events($from, $to)->where('to_status', PackageStatus::Lost));
        $delivered = $this->deliveredPackages($from, $to)
            ->selectRaw('pickups.origin_unit_id as unit_id, count(*) as total')
            ->groupBy('pickups.origin_unit_id')
            ->pluck('total', 'unit_id');

        return Unit::query()->orderBy('name')->get(['id', 'name', 'is_active'])
            ->map(fn (Unit $unit) => [
                'unit' => $unit->name,
                'orders' => (int) ($orders[$unit->id]->total ?? 0),
                'cito' => (int) ($orders[$unit->id]->cito ?? 0),
                'intake' => (int) ($intake[$unit->id] ?? 0),
                'delivered' => (int) ($delivered[$unit->id] ?? 0),
                'lost' => (int) ($lost[$unit->id] ?? 0),
                'active' => $unit->is_active,
            ])
            // Unit nonaktif hanya ditampilkan bila punya aktivitas di bulan ini.
            ->filter(fn (array $row) => $row['active'] || $row['orders'] + $row['intake'] + $row['delivered'] + $row['lost'] > 0)
            ->map(fn (array $row) => array_diff_key($row, ['active' => true]))
            ->values()
            ->all();
    }

    /**
     * Baris CSV (dipisah titik koma agar langsung terbuka rapi di Excel
     * berbahasa Indonesia).
     *
     * @return array<int, array<int, string|int|float|null>>
     */
    public function csvRows(array $report): array
    {
        $p = $report['packages'];
        $rows = [
            ['Rekap Bulanan CSSD', $report['label']],
            [],
            ['Ringkasan', 'Jumlah'],
            ['Order masuk', $report['orders']['total']],
            ['Order CITO', $report['orders']['cito']],
            ['Order selesai', $report['orders']['completed']],
            ['Order dibatalkan', $report['orders']['cancelled']],
            ['Paket didata', $p['intake']],
            ['Paket lolos steril', $p['sterile']],
            ['Paket diserahkan ke unit', $p['delivered']],
            ['Paket recall (siklus gagal)', $p['recalled']],
            ['Paket kedaluwarsa disterilkan ulang', $p['expired']],
            ['Paket hilang', $p['lost']],
            ['Paket tidak dipakai lagi', $p['retired']],
            ['Serah terima (PU)', $report['pickups']['total']],
            ['Serah terima dikonfirmasi unit', $report['pickups']['confirmed']],
            ['Rata-rata konfirmasi unit (menit)', $report['pickups']['avg_confirm_minutes']],
            ['Rata-rata waktu proses didata-steril (jam)', $report['turnaround']['avg_hours']],
            ['Median waktu proses didata-steril (jam)', $report['turnaround']['median_hours']],
            [],
            ['Siklus mesin per metode', 'Siklus', 'Lolos', 'Gagal', 'Paket'],
        ];
        foreach ($report['cycles']['by_method'] as $m) {
            $rows[] = [$m['method'], $m['total'], $m['passed'], $m['failed'], $m['packages']];
        }
        $rows[] = ['Total', $report['cycles']['total'], $report['cycles']['passed'], $report['cycles']['failed'], ''];
        $rows[] = [];
        $rows[] = ['Per unit', 'Order', 'CITO', 'Paket didata', 'Paket diserahkan', 'Hilang'];
        foreach ($report['units'] as $u) {
            $rows[] = [$u['unit'], $u['orders'], $u['cito'], $u['intake'], $u['delivered'], $u['lost']];
        }

        return $rows;
    }
}
