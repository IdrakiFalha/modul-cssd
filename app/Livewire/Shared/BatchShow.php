<?php

namespace App\Livewire\Shared;

use App\Models\ItemBatch;
use App\Services\QrCodeService;
use Livewire\Component;

class BatchShow extends Component
{
    public ItemBatch $batch;

    public function mount(ItemBatch $batch): void
    {
        $this->authorize('view', $batch);
        $this->batch = $batch;
    }

    public function render(QrCodeService $qr)
    {
        $batch = $this->batch->load([
            'instrumentSet.items',
            'item',
            'originUnit',
            'currentDeliveryOrder',
            'events.actor',
            'supersessionsAsOld.newBatch',
            'supersessionsAsOld.createdBy',
            'supersessionsAsNew.oldBatch',
            'pickups.dispatchedBy',
            'pickups.confirmedBy',
        ]);

        return view('livewire.shared.batch-show', [
            'batch' => $batch,
            'status' => $batch->statusEnum(),
            'qrDataUri' => $qr->dataUri($batch->public_code, 130),
        ]);
    }
}
