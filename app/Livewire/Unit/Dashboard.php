<?php

namespace App\Livewire\Unit;

use App\Enums\ItemBatchStatus;
use App\Enums\ZoneBucket;
use App\Models\DeliveryOrder;
use App\Models\ItemBatch;
use App\Models\Pickup;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $unitId = auth()->user()->unit_id ?? 0;

        $statusCounts = ItemBatch::query()
            ->forUnit($unitId)
            ->active()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $inProcessCount = 0;

        foreach ($statusCounts as $status => $total) {
            $enum = ItemBatchStatus::tryFrom((string) $status);
            if ($enum && in_array($enum->zone(), [ZoneBucket::Dirty, ZoneBucket::Clean], true)) {
                $inProcessCount += (int) $total;
            }
        }

        $trackedBatches = ItemBatch::query()
            ->forUnit($unitId)
            ->active()
            ->with(['instrumentSet', 'item', 'currentDeliveryOrder'])
            ->latest('status_changed_at')
            ->limit(12)
            ->get();

        $openOrders = DeliveryOrder::query()
            ->forUnit($unitId)
            ->open()
            ->latest('sent_at')
            ->limit(5)
            ->get();

        return view('livewire.unit.dashboard', [
            'openOrdersCount' => DeliveryOrder::forUnit($unitId)->open()->count(),
            'inProcessCount' => $inProcessCount,
            'sterileStoredCount' => (int) ($statusCounts[ItemBatchStatus::SterileStored->value] ?? 0),
            'pendingPickupsCount' => Pickup::forUnit($unitId)->pendingConfirmation()->count(),
            'readyPickupBatchesCount' => (int) ($statusCounts[ItemBatchStatus::ReadyForPickup->value] ?? 0),
            'inUnitCount' => (int) ($statusCounts[ItemBatchStatus::InUnit->value] ?? 0),
            'inUseCount' => (int) ($statusCounts[ItemBatchStatus::InUse->value] ?? 0),
            'trackedBatches' => $trackedBatches,
            'openOrders' => $openOrders,
        ]);
    }
}
