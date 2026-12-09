<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryOrderStatus;
use App\Enums\ItemBatchStatus;
use App\Enums\PickupStatus;
use App\Enums\ScanInputMethod;
use App\Enums\ScanStation;
use App\Exceptions\InvalidTransitionException;
use App\Livewire\Admin\AuditSearch;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Cssd\Dashboard as CssdDashboard;
use App\Livewire\Cssd\Distribution;
use App\Livewire\Shared\BatchShow;
use App\Livewire\Shared\NotificationCenter;
use App\Livewire\Unit\Dashboard as UnitDashboard;
use App\Livewire\Unit\PickupInbox;
use App\Models\Item;
use App\Models\ItemBatchEvent;
use App\Models\Pickup;
use App\Models\User;
use App\Notifications\ItemsReadyForPickup;
use App\Services\DeliveryOrderService;
use App\Services\ItemBatchTransitionService;
use App\Services\PickupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DistributionAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $cssd;

    private User $ibsUser;

    private User $igdUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::firstWhere('email', 'admin@rskemenkes.test');
        $this->cssd = User::firstWhere('email', 'cssd1@rskemenkes.test');
        $this->ibsUser = User::firstWhere('email', 'ibs@rskemenkes.test');
        $this->igdUser = User::firstWhere('email', 'igd@rskemenkes.test');
    }

    private function createSterileStoredBatchForIbs(): array
    {
        $orders = app(DeliveryOrderService::class);
        $transitions = app(ItemBatchTransitionService::class);

        $order = $orders->create($this->ibsUser, [
            'courier_name' => 'Pak Andi',
            'sent_at' => now(),
            'box_count' => 1,
        ]);

        $orders->recordIntake($order, $this->cssd, [
            ['line_type' => 'individual', 'instrument_set_id' => null, 'item_id' => Item::firstWhere('code', 'ALT-001')->id, 'quantity' => 2, 'notes' => null],
        ]);

        $batch = $order->itemBatches()->firstOrFail();

        foreach ([
            ScanStation::Washing,
            ScanStation::Drying,
            ScanStation::CleanlinessCheck,
            ScanStation::CleanlinessPass,
            ScanStation::Packaging,
            ScanStation::Sterilizing,
            ScanStation::SterileCheck,
            ScanStation::StoragePass,
        ] as $station) {
            $transitions->scan($batch->public_code, $station, $this->cssd, ScanInputMethod::Scanner);
        }

        return [$order->refresh(), $batch->refresh()];
    }

    #[Test]
    public function cssd_can_dispatch_sterile_batch_unit_can_confirm_and_mark_in_use_by_code(): void
    {
        [$order, $batch] = $this->createSterileStoredBatchForIbs();

        Livewire::actingAs($this->cssd)
            ->test(Distribution::class)
            ->set('unitId', (string) $this->ibsUser->unit_id)
            ->set('selectedBatchIds', [(string) $batch->id])
            ->set('deliveryMethod', DeliveryMethod::UnitPickup->value)
            ->set('notes', 'Rak Steril A')
            ->call('dispatchPickup')
            ->assertHasNoErrors();

        $pickup = Pickup::firstOrFail();
        $this->assertSame($this->ibsUser->unit_id, $pickup->unit_id);
        $this->assertSame(PickupStatus::PendingConfirmation, $pickup->status);
        $this->assertSame(ItemBatchStatus::ReadyForPickup->value, $batch->refresh()->status);
        $this->assertSame(DeliveryOrderStatus::ReadyForDistribution, $order->refresh()->status);

        // Notifikasi terkirim ke user unit IBS, bukan IGD.
        $this->assertSame(1, $this->ibsUser->notifications()->where('type', ItemsReadyForPickup::class)->count());
        $this->assertSame(0, $this->igdUser->notifications()->where('type', ItemsReadyForPickup::class)->count());

        // Unit lain tidak boleh mengonfirmasi pickup milik IBS.
        Livewire::actingAs($this->igdUser)
            ->test(PickupInbox::class)
            ->call('openConfirm', $pickup->id)
            ->assertForbidden();

        // Unit IBS mengonfirmasi penerimaan.
        Livewire::actingAs($this->ibsUser)
            ->test(PickupInbox::class)
            ->call('openConfirm', $pickup->id)
            ->set('receiverName', 'Ns. Rina')
            ->call('confirmReceipt')
            ->assertHasNoErrors();

        $this->assertSame(PickupStatus::Confirmed, $pickup->refresh()->status);
        $this->assertSame('Ns. Rina', $pickup->receiver_name);
        $this->assertSame(ItemBatchStatus::InUnit->value, $batch->refresh()->status);
        $this->assertSame(DeliveryOrderStatus::Completed, $order->refresh()->status);

        // Unit IBS dapat menandai Sedang Dipakai lewat scan/ketik kode label.
        Livewire::actingAs($this->ibsUser)
            ->test(PickupInbox::class)
            ->set('inUseCode', strtolower($batch->public_code))
            ->call('markInUseByCode')
            ->assertSet('inUseFeedback.type', 'success');

        $this->assertSame(ItemBatchStatus::InUse->value, $batch->refresh()->status);
    }

    #[Test]
    public function batch_show_supports_cssd_qc_transitions_inline_override_and_unit_isolation(): void
    {
        $orders = app(DeliveryOrderService::class);
        $transitions = app(ItemBatchTransitionService::class);

        $order = $orders->create($this->ibsUser, [
            'courier_name' => 'Pak Andi',
            'sent_at' => now(),
            'box_count' => 1,
        ]);

        $orders->recordIntake($order, $this->cssd, [
            ['line_type' => 'individual', 'instrument_set_id' => null, 'item_id' => Item::firstWhere('code', 'ALT-001')->id, 'quantity' => 2, 'notes' => null],
        ]);

        $batch = $order->itemBatches()->firstOrFail();

        foreach ([
            ScanStation::Washing,
            ScanStation::Drying,
            ScanStation::CleanlinessCheck,
            ScanStation::CleanlinessPass,
            ScanStation::Packaging,
            ScanStation::Sterilizing,
            ScanStation::SterileCheck,
        ] as $station) {
            $transitions->scan($batch->public_code, $station, $this->cssd, ScanInputMethod::Scanner);
        }

        // CSSD bisa memicu Kemas Ulang dari halaman detail saat gagal cek steril.
        Livewire::actingAs($this->cssd)
            ->test(BatchShow::class, ['batch' => $batch])
            ->call('moveTo', ItemBatchStatus::Packing->value)
            ->assertHasNoErrors();

        $this->assertSame(ItemBatchStatus::Packing->value, $batch->refresh()->status);

        // Nakes tidak boleh memindahkan tahap CSSD.
        Livewire::actingAs($this->ibsUser)
            ->test(BatchShow::class, ['batch' => $batch])
            ->call('moveTo', ItemBatchStatus::Sterilizing->value)
            ->assertForbidden();

        // Admin bisa melakukan override langsung dari halaman detail batch.
        Livewire::actingAs($this->admin)
            ->test(BatchShow::class, ['batch' => $batch])
            ->call('openOverride')
            ->set('targetStatus', ItemBatchStatus::SterileStored->value)
            ->set('overrideReason', 'Verifikasi fisik ulang di ruang steril')
            ->call('applyOverride')
            ->assertHasNoErrors();

        $this->assertSame(ItemBatchStatus::SterileStored->value, $batch->refresh()->status);

        app(PickupService::class)->dispatch(
            $this->ibsUser->unit_id,
            [$batch->id],
            DeliveryMethod::DirectDelivery,
            $this->cssd,
        );

        $this->actingAs($this->ibsUser)
            ->get(route('batches.show', $batch))
            ->assertOk()
            ->assertSee($batch->public_code);

        $this->actingAs($this->igdUser)
            ->get(route('batches.show', $batch))
            ->assertForbidden();

        Livewire::actingAs($this->ibsUser)
            ->test(NotificationCenter::class)
            ->assertSee('Alat steril siap distribusi')
            ->call('markAllAsRead');

        $this->assertSame(0, $this->ibsUser->unreadNotifications()->count());
    }

    #[Test]
    public function dashboards_and_admin_audit_override_require_reason(): void
    {
        [, $batch] = $this->createSterileStoredBatchForIbs();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->cssd)->get(route('cssd.dashboard'))->assertOk();
        $this->actingAs($this->ibsUser)->get(route('unit.dashboard'))->assertOk();

        Livewire::actingAs($this->admin)->test(AdminDashboard::class)->assertSee($batch->public_code);
        Livewire::actingAs($this->cssd)->test(CssdDashboard::class)->assertSee($batch->public_code);
        Livewire::actingAs($this->ibsUser)->test(UnitDashboard::class)->assertSee($batch->public_code);

        // Non-admin ditolak pada rute audit maupun service override.
        $this->actingAs($this->cssd)->get(route('admin.audit'))->assertForbidden();

        $this->expectException(InvalidTransitionException::class);
        app(ItemBatchTransitionService::class)->adminOverride($batch, ItemBatchStatus::Lost, $this->cssd, 'Alasan');

        // Alasan kosong ditolak validasi Livewire.
        Livewire::actingAs($this->admin)
            ->test(AuditSearch::class)
            ->call('openOverride', $batch->id)
            ->set('targetStatus', ItemBatchStatus::Lost->value)
            ->set('overrideReason', '')
            ->call('applyOverride')
            ->assertHasErrors(['overrideReason']);

        // Dengan alasan valid, override tercatat permanen.
        Livewire::actingAs($this->admin)
            ->test(AuditSearch::class)
            ->call('openOverride', $batch->id)
            ->set('targetStatus', ItemBatchStatus::Lost->value)
            ->set('overrideReason', 'Tidak ditemukan saat stock opname rak steril')
            ->call('applyOverride')
            ->assertHasNoErrors();

        $this->assertSame(ItemBatchStatus::Lost->value, $batch->refresh()->status);
        $overrideEvent = ItemBatchEvent::where('item_batch_id', $batch->id)->where('is_admin_override', true)->firstOrFail();
        $this->assertSame('Tidak ditemukan saat stock opname rak steril', $overrideEvent->note);
    }
}
