<?php

namespace Tests\Feature;

use App\Enums\DeliveryOrderStatus;
use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Enums\ScanStation;
use App\Exceptions\InvalidTransitionException;
use App\Livewire\Cssd\BarcodeReplacement;
use App\Livewire\Cssd\ScanStation as ScanStationPage;
use App\Models\DeliveryOrder;
use App\Models\InstrumentSet;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\ItemBatchSupersession;
use App\Models\User;
use App\Services\BarcodeReplacementService;
use App\Services\DeliveryOrderService;
use App\Services\ItemBatchTransitionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ScanStationTest extends TestCase
{
    use RefreshDatabase;

    private User $cssd;

    private User $admin;

    private User $nakes;

    private ItemBatchTransitionService $transitions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->cssd = User::firstWhere('email', 'cssd1@rskemenkes.test');
        $this->admin = User::firstWhere('email', 'admin@rskemenkes.test');
        $this->nakes = User::firstWhere('email', 'ibs@rskemenkes.test');
        $this->transitions = app(ItemBatchTransitionService::class);
    }

    /**
     * Order berisi 4 batch: 2 Per Barang (masing-masing 1 batch berisi N pcs)
     * dan 1 baris Per Set qty 2 (2 batch, satu QR per set).
     */
    private function orderWithBatches(): DeliveryOrder
    {
        $service = app(DeliveryOrderService::class);

        $order = $service->create($this->nakes, [
            'courier_name' => 'Pak Budi',
            'sent_at' => now(),
            'box_count' => 1,
        ]);

        $service->recordIntake($order, $this->cssd, [
            ['line_type' => 'individual', 'instrument_set_id' => null, 'item_id' => Item::firstWhere('code', 'ALT-001')->id, 'quantity' => 3, 'notes' => null],
            ['line_type' => 'individual', 'instrument_set_id' => null, 'item_id' => Item::firstWhere('code', 'ALT-002')->id, 'quantity' => 2, 'notes' => null],
            ['line_type' => 'set', 'instrument_set_id' => InstrumentSet::firstWhere('code', 'SET-MINOR')->id, 'item_id' => null, 'quantity' => 2, 'notes' => null],
        ]);

        return $order->refresh();
    }

    private function lastEvent(ItemBatch $batch): ItemBatchEvent
    {
        return ItemBatchEvent::where('item_batch_id', $batch->id)->orderBy('occurred_at')->orderBy('id')->get()->last();
    }

    private function scan(ItemBatch $batch, ScanStation $station): ItemBatchEvent
    {
        return $this->transitions->scan($batch->public_code, $station, $this->cssd, ScanInputMethod::Scanner);
    }

    #[Test]
    public function state_machine_defines_the_expected_path_and_zones(): void
    {
        $this->assertTrue(ItemBatchStatus::ReturnedDirty->canTransitionTo(ItemBatchStatus::Washing));
        $this->assertFalse(ItemBatchStatus::ReturnedDirty->canTransitionTo(ItemBatchStatus::Packing));
        $this->assertTrue(ItemBatchStatus::Drying->canTransitionTo(ItemBatchStatus::CleanlinessCheckPending));
        $this->assertTrue(ItemBatchStatus::CleanlinessCheckPending->canTransitionTo(ItemBatchStatus::CleanPendingPack));
        $this->assertTrue(ItemBatchStatus::CleanlinessCheckPending->canTransitionTo(ItemBatchStatus::Washing));
        $this->assertTrue(ItemBatchStatus::CleanPendingPack->canTransitionTo(ItemBatchStatus::Packing));
        $this->assertTrue(ItemBatchStatus::Sterilizing->canTransitionTo(ItemBatchStatus::SterileCheckPending));
        $this->assertTrue(ItemBatchStatus::SterileCheckPending->canTransitionTo(ItemBatchStatus::SterileStored));
        $this->assertTrue(ItemBatchStatus::SterileCheckPending->canTransitionTo(ItemBatchStatus::Packing));
        $this->assertTrue(ItemBatchStatus::SterileCheckPending->canTransitionTo(ItemBatchStatus::Washing));
        $this->assertSame([], ItemBatchStatus::Superseded->allowedTransitions());

        $this->assertTrue(ItemBatchStatus::Lost->isTerminal());
        $this->assertFalse(ItemBatchStatus::SterileStored->isTerminal());
        $this->assertNotContains('superseded', ItemBatchStatus::activeValues());
        $this->assertContains('returned_dirty', ItemBatchStatus::activeValues());
        $this->assertContains('cleanliness_check_pending', ItemBatchStatus::activeValues());
        $this->assertContains('clean_pending_pack', ItemBatchStatus::activeValues());
        $this->assertContains('sterile_check_pending', ItemBatchStatus::activeValues());

        $this->assertCount(9, ScanStation::cases());

        foreach (ScanStation::cases() as $station) {
            $this->assertSame($station->targetStatus()->zone(), $station->zone());
        }
    }

    #[Test]
    public function a_scan_moves_the_batch_logs_an_event_and_starts_the_order(): void
    {
        $order = $this->orderWithBatches();
        $batch = $order->itemBatches()->first();

        $result = $this->scan($batch, ScanStation::Washing);

        $this->assertTrue($result->wasRecentlyCreated);
        $this->assertSame(ItemBatchStatus::Washing->value, $batch->refresh()->status);
        $this->assertSame(DeliveryOrderStatus::Processing, $order->refresh()->status);

        $event = $this->lastEvent($batch);
        $this->assertSame(ItemBatchStatus::ReturnedDirty, $event->from_status);
        $this->assertSame(ItemBatchStatus::Washing, $event->to_status);
        $this->assertSame(ScanInputMethod::Scanner, $event->input_method);
        $this->assertSame('washing', $event->station_context);
        $this->assertSame($this->cssd->id, $event->actor_user_id);
    }

    #[Test]
    public function scanning_the_same_station_twice_is_idempotent(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();

        $this->scan($batch, ScanStation::Washing);
        $eventsBefore = ItemBatchEvent::count();

        $second = $this->scan($batch, ScanStation::Washing);

        $this->assertFalse($second->wasRecentlyCreated);
        $this->assertSame($this->lastEvent($batch)->id, $second->id);
        $this->assertSame($eventsBefore, ItemBatchEvent::count());
        $this->assertSame(ItemBatchStatus::Washing->value, $batch->refresh()->status);
    }

    #[Test]
    public function scanning_the_wrong_station_is_rejected_without_side_effects(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();
        $eventsBefore = ItemBatchEvent::count();

        try {
            $this->scan($batch, ScanStation::Packaging);
            $this->fail('Seharusnya ditolak.');
        } catch (InvalidTransitionException $e) {
            $this->assertStringContainsString('Sedang Dicuci', $e->getMessage());
        }

        $this->assertSame(ItemBatchStatus::ReturnedDirty->value, $batch->refresh()->status);
        $this->assertSame($eventsBefore, ItemBatchEvent::count());
    }

    #[Test]
    public function a_batch_can_walk_the_whole_cycle_with_rewash_and_repack(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();

        foreach ([
            ScanStation::Washing,
            ScanStation::Drying,
            ScanStation::CleanlinessCheck,
            ScanStation::Rewash,
            ScanStation::Drying,
            ScanStation::CleanlinessCheck,
            ScanStation::CleanlinessPass,
            ScanStation::Packaging,
            ScanStation::Sterilizing,
            ScanStation::SterileCheck,
            ScanStation::Packaging,
            ScanStation::Sterilizing,
            ScanStation::SterileCheck,
            ScanStation::StoragePass,
        ] as $station) {
            $this->scan($batch, $station);
        }

        $this->assertSame(ItemBatchStatus::SterileStored->value, $batch->refresh()->status);
        // 1 event pendataan awal + 14 event scan.
        $this->assertSame(15, ItemBatchEvent::where('item_batch_id', $batch->id)->count());

        // Sudah di gudang steril: stasiun lain menolak.
        $this->expectException(InvalidTransitionException::class);
        $this->scan($batch, ScanStation::Washing);
    }

    #[Test]
    public function unknown_code_is_rejected(): void
    {
        $this->expectException(InvalidTransitionException::class);

        $this->transitions->scan('CSSD-TIDAKADA', ScanStation::Washing, $this->cssd, ScanInputMethod::Manual);
    }

    #[Test]
    public function codes_are_normalised_before_lookup(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();

        $result = $this->transitions->scan('  '.strtolower($batch->public_code).' ', ScanStation::Washing, $this->cssd, ScanInputMethod::Manual);

        $this->assertSame($batch->id, $result->item_batch_id);
    }

    #[Test]
    public function batch_events_are_append_only(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();
        $this->scan($batch, ScanStation::Washing);
        $event = $this->lastEvent($batch);

        try {
            $event->update(['note' => 'diubah']);
            $this->fail('Update seharusnya diblokir.');
        } catch (RuntimeException) {
            // diharapkan
        }

        try {
            $event->delete();
            $this->fail('Delete seharusnya diblokir.');
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertDatabaseHas('item_batch_events', ['id' => $event->id, 'to_status' => 'washing', 'note' => null]);
    }

    #[Test]
    public function reprint_creates_a_new_barcode_and_closes_the_old_one(): void
    {
        $order = $this->orderWithBatches();
        $old = $order->itemBatches()->first();
        $this->scan($old, ScanStation::Washing);

        $new = app(BarcodeReplacementService::class)->reprint($old->public_code, $this->cssd, 'Label rusak');

        $this->assertNotSame($old->public_code, $new->public_code);
        $this->assertSame(ItemBatchStatus::Washing->value, $new->status);
        $this->assertSame($old->item_id, $new->item_id);
        $this->assertSame($old->quantity, $new->quantity);
        $this->assertSame($order->id, $new->current_delivery_order_id);
        $this->assertCount(2, $new->lineage());

        $this->assertSame(ItemBatchStatus::Superseded->value, $old->refresh()->status);
        $this->assertDatabaseHas('item_batch_supersessions', ['old_item_batch_id' => $old->id, 'new_item_batch_id' => $new->id]);
        $this->assertNotContains($old->id, ItemBatch::active()->pluck('id')->all());

        // Scan barcode lama diarahkan ke barcode baru.
        try {
            $this->transitions->scan($old->public_code, ScanStation::Drying, $this->cssd, ScanInputMethod::Manual);
            $this->fail('Seharusnya ditolak.');
        } catch (InvalidTransitionException $e) {
            $this->assertStringContainsString($new->public_code, $e->getMessage());
        }

        // Barcode lama tidak bisa diganti dua kali.
        $this->expectException(InvalidTransitionException::class);
        app(BarcodeReplacementService::class)->reprint($old->public_code, $this->cssd, 'lagi');
    }

    #[Test]
    public function several_loose_batches_can_be_assembled_into_one_set(): void
    {
        $order = $this->orderWithBatches();
        $loose = $order->itemBatches()->where('batch_type', 'individual')->get();
        $set = InstrumentSet::firstWhere('code', 'SET-HECTING');

        foreach ($loose as $b) {
            $this->scan($b, ScanStation::Washing);
            $this->scan($b, ScanStation::Drying);
        }

        $new = app(BarcodeReplacementService::class)->assembleSet(
            $loose->pluck('public_code')->all(), $set->id, $this->cssd, 'Dirakit jadi Set Hecting',
        );

        $this->assertSame(ItemBatchStatus::Drying->value, $new->status);
        $this->assertSame($set->id, $new->instrument_set_id);
        $this->assertSame(1, $new->quantity);
        $this->assertSame($loose->count(), ItemBatchSupersession::where('new_item_batch_id', $new->id)->count());
        $this->assertSame($loose->count(), ItemBatch::where('status', 'superseded')->count());
    }

    #[Test]
    public function batches_at_different_stages_cannot_be_merged(): void
    {
        $order = $this->orderWithBatches();
        [$a, $b] = $order->itemBatches()->where('batch_type', 'individual')->get()->all();
        $this->scan($a, ScanStation::Washing);

        $this->expectException(InvalidTransitionException::class);

        app(BarcodeReplacementService::class)->assembleSet(
            [$a->public_code, $b->public_code], InstrumentSet::firstWhere('code', 'SET-HECTING')->id, $this->cssd, 'uji',
        );
    }

    #[Test]
    public function scan_station_page_reports_success_duplicate_error_and_clears_log(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();

        Livewire::actingAs($this->cssd)
            ->test(ScanStationPage::class)
            ->call('submitCode', $batch->public_code, 'camera')
            ->assertSet('feedback.type', 'error')
            ->call('selectStation', 'washing')
            ->call('submitCode', $batch->public_code, 'camera')
            ->assertSet('feedback.type', 'success')
            ->call('submitCode', $batch->public_code, 'camera')
            ->assertSet('feedback.type', 'duplicate')
            ->call('selectStation', 'packaging')
            ->call('submitCode', $batch->public_code, 'scanner')
            ->assertSet('feedback.type', 'error')
            ->call('clearRecent')
            ->assertSet('recent', []);

        $this->assertSame(ItemBatchStatus::Washing->value, $batch->refresh()->status);
        $this->assertSame(ScanInputMethod::Camera, $this->lastEvent($batch)->input_method);
    }

    #[Test]
    public function scan_and_replacement_pages_are_limited_to_cssd_and_admin(): void
    {
        $this->actingAs($this->nakes)->get(route('cssd.scan'))->assertForbidden();
        $this->actingAs($this->nakes)->get(route('cssd.barcode-replacement'))->assertForbidden();

        $this->actingAs($this->cssd)->get(route('cssd.scan'))->assertOk();
        $this->actingAs($this->cssd)->get(route('cssd.barcode-replacement'))->assertOk();
    }

    #[Test]
    public function barcode_replacement_page_reprints_a_label(): void
    {
        $batch = $this->orderWithBatches()->itemBatches()->first();

        $component = Livewire::actingAs($this->cssd)
            ->test(BarcodeReplacement::class)
            ->set('codeInput', $batch->public_code)
            ->call('addCode')
            ->assertSet('oldCodes', [$batch->public_code])
            ->set('reason', 'Label rusak')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotNull($component->get('newCode'));
        $this->assertSame(ItemBatchStatus::Superseded->value, $batch->refresh()->status);
    }
}
