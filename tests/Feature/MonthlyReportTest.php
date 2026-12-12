<?php

namespace Tests\Feature;

use App\Enums\CycleResult;
use App\Enums\DeliveryMethod;
use App\Enums\DeliveryOrderStatus;
use App\Enums\PackageStatus;
use App\Enums\PackageType;
use App\Enums\ScanInputMethod;
use App\Enums\SterilizationMethod;
use App\Livewire\Cssd\MonthlyReport;
use App\Models\DeliveryOrder;
use App\Models\Item;
use App\Models\Package;
use App\Models\PackageEvent;
use App\Models\Pickup;
use App\Models\SterilizationCycle;
use App\Models\Sterilizer;
use App\Models\Unit;
use App\Models\User;
use App\Services\MonthlyReportService;
use App\Services\PublicCodeGenerator;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Rekap bulanan: angka dihitung dari jejak audit pada rentang bulan yang
 * dipilih saja. Data dibuat di Juni 2025 (jauh dari data demo yang memakai
 * tanggal sekarang), plus beberapa kejadian di Mei/Juli sebagai pengecoh.
 */
class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    private User $cssd;

    private Unit $ibs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->cssd = User::firstWhere('email', 'cssd1@rskemenkes.test');
        $this->ibs = Unit::firstWhere('code', 'IBS');
    }

    private function package(): Package
    {
        return Package::create([
            'public_code' => app(PublicCodeGenerator::class)->generate(),
            'package_type' => PackageType::Individual,
            'item_id' => Item::firstWhere('code', 'ALT-001')->id,
            'quantity' => 1,
            'status' => PackageStatus::InStorage,
            'status_changed_at' => now(),
            'origin_unit_id' => $this->ibs->id,
        ]);
    }

    private function event(Package $package, ?PackageStatus $from, PackageStatus $to, string $at, string $station = 'Tes'): void
    {
        PackageEvent::create([
            'package_id' => $package->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $this->cssd->id,
            'input_method' => ScanInputMethod::Manual,
            'station_context' => $station,
            'is_admin_override' => false,
            'occurred_at' => CarbonImmutable::parse($at),
        ]);
    }

    private function seedJune(): void
    {
        // 2 paket didata di Juni, 1 di Mei (pengecoh)
        $a = $this->package();
        $b = $this->package();
        $old = $this->package();
        $this->event($a, null, PackageStatus::ReturnedDirty, '2025-06-02 08:00', 'Pendataan CSSD');
        $this->event($b, null, PackageStatus::ReturnedDirty, '2025-06-03 08:00', 'Pendataan CSSD');
        $this->event($old, null, PackageStatus::ReturnedDirty, '2025-05-31 23:00', 'Pendataan CSSD');

        // a: lolos steril 10 jam kemudian; b: 30 jam; old: masuk gudang 1 Juni (dihitung di Juni, 9 jam)
        $this->event($a, PackageStatus::SterileCheckPending, PackageStatus::InStorage, '2025-06-02 18:00');
        $this->event($b, PackageStatus::SterileCheckPending, PackageStatus::InStorage, '2025-06-04 14:00');
        $this->event($old, PackageStatus::SterileCheckPending, PackageStatus::InStorage, '2025-06-01 08:00');

        // recall, kedaluwarsa, hilang
        $this->event($a, PackageStatus::InStorage, PackageStatus::Packaging, '2025-06-10 09:00', 'Recall Siklus Gagal');
        $this->event($b, PackageStatus::InStorage, PackageStatus::Packaging, '2025-06-11 09:00', 'Kedaluwarsa Steril');
        $this->event($old, PackageStatus::InUse, PackageStatus::Lost, '2025-06-20 09:00');
        $this->event($old, PackageStatus::InUse, PackageStatus::Lost, '2025-07-01 00:00'); // pengecoh Juli

        // 1 serah terima Juni berisi 2 paket, dikonfirmasi 30 menit kemudian
        $pickup = Pickup::create([
            'pickup_number' => 'PU-TES-0001',
            'origin_unit_id' => $this->ibs->id,
            'delivery_method' => DeliveryMethod::DirectDelivery,
            'dispatched_by_user_id' => $this->cssd->id,
            'dispatched_at' => CarbonImmutable::parse('2025-06-05 10:00'),
            'confirmed_by_user_id' => $this->cssd->id,
            'confirmed_at' => CarbonImmutable::parse('2025-06-05 10:30'),
        ]);
        $pickup->packages()->attach([$a->id, $b->id]);

        // siklus: 1 autoclave lolos, 1 gagal; 1 plasma di Juli (pengecoh)
        $auto = Sterilizer::where('method', SterilizationMethod::Autoclave)->firstOrFail();
        foreach ([['LD-T1', CycleResult::Passed, '2025-06-02 12:00'], ['LD-T2', CycleResult::Failed, '2025-06-09 12:00'], ['LD-T3', CycleResult::Passed, '2025-07-02 12:00']] as [$no, $result, $at]) {
            SterilizationCycle::create([
                'cycle_number' => $no,
                'sterilizer_id' => $auto->id,
                'method' => SterilizationMethod::Autoclave,
                'operator_user_id' => $this->cssd->id,
                'started_at' => CarbonImmutable::parse($at),
                'result' => $result,
            ]);
        }

        // 2 order IBS di Juni (1 CITO) + 1 di Mei (pengecoh)
        $nakes = User::firstWhere('email', 'ibs@rskemenkes.test');
        foreach ([['DO-T1', true, '2025-06-15 08:00'], ['DO-T2', false, '2025-06-16 08:00'], ['DO-T3', false, '2025-05-20 08:00']] as [$no, $cito, $at]) {
            $this->travelTo(CarbonImmutable::parse($at));
            DeliveryOrder::create([
                'order_number' => $no,
                'origin_unit_id' => $this->ibs->id,
                'submitted_by_user_id' => $nakes->id,
                'sent_at' => now(),
                'box_count' => 1,
                'is_cito' => $cito,
                'status' => DeliveryOrderStatus::Completed,
            ]);
        }
        $this->travelBack();
    }

    #[Test]
    public function angka_rekap_hanya_menghitung_kejadian_di_bulan_terpilih(): void
    {
        $this->seedJune();

        $r = app(MonthlyReportService::class)->build(CarbonImmutable::create(2025, 6, 1));

        $this->assertSame('Juni 2025', $r['label']);
        $this->assertSame(['total' => 2, 'cito' => 1], array_intersect_key($r['orders'], ['total' => 0, 'cito' => 0]));
        $this->assertSame(2, $r['packages']['intake']);
        $this->assertSame(3, $r['packages']['sterile']);
        $this->assertSame(1, $r['packages']['recalled']);
        $this->assertSame(1, $r['packages']['expired']);
        $this->assertSame(1, $r['packages']['lost']);
        $this->assertSame(2, $r['packages']['delivered']);
        $this->assertSame(['total' => 1, 'confirmed' => 1, 'avg_confirm_minutes' => 30], $r['pickups']);

        // waktu proses: 9, 10, 30 jam → rata-rata 16,3, median 10
        $this->assertSame(3, $r['turnaround']['count']);
        $this->assertSame(16.3, $r['turnaround']['avg_hours']);
        $this->assertSame(10.0, $r['turnaround']['median_hours']);

        $this->assertSame(2, $r['cycles']['total']);
        $this->assertSame(1, $r['cycles']['failed']);
        $this->assertSame('Autoclave (Steam)', $r['cycles']['by_method'][0]['method']);

        $ibs = collect($r['units'])->firstWhere('unit', $this->ibs->name);
        $this->assertSame(['orders' => 2, 'cito' => 1, 'intake' => 2, 'delivered' => 2, 'lost' => 1], array_diff_key($ibs, ['unit' => 0]));
    }

    #[Test]
    public function bulan_tanpa_kegiatan_menghasilkan_nol_tanpa_error(): void
    {
        $r = app(MonthlyReportService::class)->build(CarbonImmutable::create(2020, 1, 1));

        $this->assertSame(0, $r['packages']['intake']);
        $this->assertNull($r['turnaround']['avg_hours']);
        $this->assertSame([], $r['cycles']['by_method']);
    }

    #[Test]
    public function halaman_rekap_bisa_dibuka_admin_dan_cssd_tapi_tidak_unit(): void
    {
        foreach (['admin@rskemenkes.test', 'cssd1@rskemenkes.test'] as $email) {
            $this->actingAs(User::firstWhere('email', $email))
                ->get('/cssd/rekap?bulan=2025-06')
                ->assertOk()
                ->assertSee('Rekap Bulanan')
                ->assertSee('Juni 2025');
        }

        $this->actingAs(User::firstWhere('email', 'ibs@rskemenkes.test'))
            ->get('/cssd/rekap')
            ->assertForbidden();
    }

    #[Test]
    public function bulan_masa_depan_atau_salah_format_jatuh_ke_bulan_berjalan(): void
    {
        $this->actingAs($this->cssd);
        $now = now()->format('Y-m');

        Livewire::withQueryParams(['bulan' => '2999-01'])->test(MonthlyReport::class)->assertSet('month', $now);
        Livewire::withQueryParams(['bulan' => 'abc'])->test(MonthlyReport::class)->assertSet('month', $now);
        Livewire::test(MonthlyReport::class)->set('month', '2025-06')->call('previous')->assertSet('month', '2025-05');
    }

    #[Test]
    public function ekspor_csv_berisi_ringkasan_dan_per_unit(): void
    {
        $this->seedJune();
        $this->actingAs($this->cssd);

        $response = Livewire::withQueryParams(['bulan' => '2025-06'])->test(MonthlyReport::class)->call('exportCsv');
        $response->assertFileDownloaded('rekap-cssd-2025-06.csv');

        $rows = app(MonthlyReportService::class)->csvRows(app(MonthlyReportService::class)->build(CarbonImmutable::create(2025, 6, 1)));
        $this->assertContains(['Paket didata', 2], $rows);
        $this->assertContains([$this->ibs->name, 2, 1, 2, 2, 1], $rows);
    }
}
