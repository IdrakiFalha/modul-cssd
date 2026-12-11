<?php

namespace App\Livewire\Cssd;

use App\Enums\ItemBatchStatus;
use App\Enums\ScanStation;
use App\Enums\ZoneBucket;
use App\Models\DeliveryOrder;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\Pickup;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $statusCounts = ItemBatch::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $dirtyCount = 0;
        $cleanCount = 0;
        $flowCounts = [
            'dirty' => 0,
            'clean' => 0,
            'sterile' => 0,
            'unit' => 0,
        ];

        foreach ($statusCounts as $status => $total) {
            $enum = ItemBatchStatus::tryFrom((string) $status);
            if ($enum?->zone() === ZoneBucket::Dirty) {
                $dirtyCount += (int) $total;
            } elseif ($enum?->zone() === ZoneBucket::Clean) {
                $cleanCount += (int) $total;
            }

            if ($enum) {
                $stage = $enum->flowStage();
                if (array_key_exists($stage, $flowCounts)) {
                    $flowCounts[$stage] += (int) $total;
                }
            }
        }

        $awaitingOrders = DeliveryOrder::query()
            ->awaitingIntake()
            ->with(['originUnit', 'submittedBy'])
            ->latest('sent_at')
            ->limit(6)
            ->get();

        $recentEvents = ItemBatchEvent::query()
            ->with(['itemBatch.instrumentSet', 'itemBatch.item', 'actor'])
            ->latest('occurred_at')
            ->latest('id')
            ->limit(8)
            ->get();

        $stationWaitingCounts = [];

        foreach (ScanStation::cases() as $station) {
            $waiting = 0;

            foreach ($station->expectedFromStatuses() as $expected) {
                $waiting += (int) ($statusCounts[$expected->value] ?? 0);
            }

            $stationWaitingCounts[$station->value] = $waiting;
        }

        return view('livewire.cssd.dashboard', [
            'awaitingIntakeCount' => DeliveryOrder::awaitingIntake()->count(),
            'dirtyCount' => $dirtyCount,
            'cleanCount' => $cleanCount,
            'sterileStoredCount' => (int) ($statusCounts[ItemBatchStatus::SterileStored->value] ?? 0),
            'pendingPickupsCount' => Pickup::pendingConfirmation()->count(),
            'flowCounts' => $flowCounts,
            'stations' => ScanStation::cases(),
            'dirtyStations' => ScanStation::dirtyZoneStations(),
            'cleanStations' => ScanStation::cleanAndSterileStations(),
            'stationWaitingCounts' => $stationWaitingCounts,
            'awaitingOrders' => $awaitingOrders,
            'recentEvents' => $recentEvents,
        ]);
    }
}
