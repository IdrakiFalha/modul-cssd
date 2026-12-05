<?php

namespace Tests\Feature;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryOrderStatus;
use App\Livewire\Unit\OrderCreate;
use App\Livewire\Unit\OrderList;
use App\Livewire\Unit\OrderShow;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderEvent;
use App\Models\User;
use App\Services\DeliveryOrderService;
use App\Services\DocumentNumberGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class UnitOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $ibsUser;

    private User $igdUser;

    private User $cssdUser;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->ibsUser = User::firstWhere('email', 'ibs@rskemenkes.test');
        $this->igdUser = User::firstWhere('email', 'igd@rskemenkes.test');
        $this->cssdUser = User::firstWhere('email', 'cssd1@rskemenkes.test');
        $this->adminUser = User::firstWhere('email', 'admin@rskemenkes.test');
    }

    #[Test]
    public function enums_provide_expected_labels_and_helpers(): void
    {
        $this->assertSame('Menunggu Pendataan CSSD', DeliveryOrderStatus::PendingCssdIntake->label());
        $this->assertFalse(DeliveryOrderStatus::PendingCssdIntake->detailVisibleToUnit());
        $this->assertFalse(DeliveryOrderStatus::Cancelled->detailVisibleToUnit());
        $this->assertTrue(DeliveryOrderStatus::IntakeRecorded->detailVisibleToUnit());
        $this->assertFalse(DeliveryOrderStatus::Completed->isOpen());
        $this->assertTrue(DeliveryOrderStatus::Processing->isOpen());

        $this->assertSame('Diambil Unit', DeliveryMethod::UnitPickup->label());
        $this->assertSame('Diantar CSSD', DeliveryMethod::DirectDelivery->label());
        $this->assertCount(2, DeliveryMethod::options());
    }

    #[Test]
    public function document_number_generator_increments_sequentially_per_day(): void
    {
        $generator = app(DocumentNumberGenerator::class);
        $service = app(DeliveryOrderService::class);
        $today = now()->format('Ymd');

        $first = $service->create($this->ibsUser, [
            'courier_name' => 'Petugas A',
            'sent_at' => now(),
            'box_count' => 1,
        ]);

        $this->assertSame("DO-{$today}-0001", $first->order_number);
        $this->assertSame("DO-{$today}-0002", $generator->deliveryOrder());
    }

    #[Test]
    public function delivery_order_event_is_append_only(): void
    {
        $order = app(DeliveryOrderService::class)->create($this->ibsUser, [
            'courier_name' => 'Petugas A',
            'sent_at' => now(),
            'box_count' => 2,
        ]);

        $event = $order->events()->firstOrFail();

        $this->expectException(RuntimeException::class);
        $event->update(['note' => 'Diubah']);
    }

    #[Test]
    public function unit_user_can_create_view_and_cancel_own_order(): void
    {
        Livewire::actingAs($this->ibsUser)
            ->test(OrderCreate::class)
            ->set('courier_name', 'Ns. Budi')
            ->set('sent_at', now()->format('Y-m-d\TH:i'))
            ->set('box_count', 3)
            ->set('notes', 'Instrumen bedah')
            ->call('save')
            ->assertRedirect();

        $order = DeliveryOrder::firstOrFail();
        $this->assertSame($this->ibsUser->unit_id, $order->origin_unit_id);
        $this->assertSame(DeliveryOrderStatus::PendingCssdIntake, $order->status);
        $this->assertSame(1, $order->events()->count());

        Livewire::actingAs($this->ibsUser)
            ->test(OrderList::class)
            ->assertSee($order->order_number);

        Livewire::actingAs($this->ibsUser)
            ->test(OrderShow::class, ['order' => $order])
            ->set('showCancel', true)
            ->set('cancelReason', 'Salah input jumlah box')
            ->call('cancel')
            ->assertHasNoErrors();

        $this->assertSame(DeliveryOrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(2, $order->events()->count());
        $this->assertInstanceOf(DeliveryOrderEvent::class, $order->events()->latest('id')->first());
    }

    #[Test]
    public function unit_user_cannot_see_or_open_other_units_orders(): void
    {
        $ibsOrder = app(DeliveryOrderService::class)->create($this->ibsUser, [
            'courier_name' => 'Petugas IBS',
            'sent_at' => now(),
            'box_count' => 1,
        ]);

        $igdOrder = app(DeliveryOrderService::class)->create($this->igdUser, [
            'courier_name' => 'Petugas IGD',
            'sent_at' => now(),
            'box_count' => 2,
        ]);

        $this->assertTrue($this->ibsUser->can('view', $ibsOrder));
        $this->assertFalse($this->ibsUser->can('view', $igdOrder));
        $this->assertTrue($this->cssdUser->can('view', $igdOrder));
        $this->assertTrue($this->adminUser->can('view', $igdOrder));

        Livewire::actingAs($this->ibsUser)
            ->test(OrderList::class)
            ->assertSee($ibsOrder->order_number)
            ->assertDontSee($igdOrder->order_number);

        $this->actingAs($this->ibsUser)
            ->get(route('unit.orders.show', $igdOrder))
            ->assertForbidden();

        $this->actingAs($this->ibsUser)
            ->get(route('unit.orders.show', $ibsOrder))
            ->assertOk();

        $this->actingAs($this->ibsUser)
            ->get(route('unit.orders.create'))
            ->assertOk();

        $this->actingAs($this->cssdUser)
            ->get(route('unit.orders'))
            ->assertForbidden();
    }
}
