<?php

namespace App\Livewire\Admin;

use App\Enums\ItemBatchStatus;
use App\Enums\ZoneBucket;
use App\Models\DeliveryOrder;
use App\Models\InstrumentSet;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\Pickup;
use App\Models\Unit;
use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $statusCounts = ItemBatch::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $zoneCounts = [
            ZoneBucket::Dirty->value => 0,
            ZoneBucket::Clean->value => 0,
            ZoneBucket::Sterile->value => 0,
            ZoneBucket::Inactive->value => 0,
        ];

        $flowCounts = [
            'dirty' => 0,
            'clean' => 0,
            'sterile' => 0,
            'unit' => 0,
        ];

        foreach ($statusCounts as $status => $total) {
            $enum = ItemBatchStatus::tryFrom((string) $status);

            if ($enum) {
                $zoneCounts[$enum->zone()->value] += (int) $total;

                $stage = $enum->flowStage();
                if (array_key_exists($stage, $flowCounts)) {
                    $flowCounts[$stage] += (int) $total;
                }
            }
        }

        $recentEvents = ItemBatchEvent::query()
            ->with(['itemBatch.instrumentSet', 'itemBatch.item', 'actor'])
            ->latest('occurred_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('livewire.admin.dashboard', [
            'zones' => ZoneBucket::cases(),
            'zoneCounts' => $zoneCounts,
            'flowCounts' => $flowCounts,
            'openOrdersCount' => DeliveryOrder::open()->count(),
            'pendingPickupsCount' => Pickup::pendingConfirmation()->count(),
            'activeUnitsCount' => Unit::active()->count(),
            'activeItemsCount' => Item::active()->count(),
            'activeSetsCount' => InstrumentSet::active()->count(),
            'activeUsersCount' => User::active()->count(),
            'recentEvents' => $recentEvents,
        ]);
    }
}
