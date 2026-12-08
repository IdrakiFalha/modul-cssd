<?php

namespace App\Livewire\Unit;

use App\Enums\ItemBatchStatus;
use App\Enums\PickupStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Models\Pickup;
use App\Services\PickupService;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class PickupInbox extends Component
{
    use WithPagination;

    public bool $showConfirmModal = false;

    public ?int $confirmingPickupId = null;

    public string $receiverName = '';

    public ?string $feedbackError = null;

    public function openConfirm(int $pickupId): void
    {
        $pickup = Pickup::findOrFail($pickupId);
        $this->authorize('confirm', $pickup);

        $this->confirmingPickupId = $pickup->id;
        $this->receiverName = auth()->user()->name;
        $this->feedbackError = null;
        $this->showConfirmModal = true;
    }

    #[On('close-modal')]
    public function closeModal(): void
    {
        $this->showConfirmModal = false;
        $this->confirmingPickupId = null;
        $this->resetErrorBag();
    }

    public function confirmReceipt(PickupService $service): void
    {
        $this->validate([
            'receiverName' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'receiverName.required' => 'Nama penerima wajib diisi.',
        ]);

        $pickup = Pickup::findOrFail($this->confirmingPickupId);
        $this->authorize('confirm', $pickup);

        try {
            $service->confirmReceipt($pickup, auth()->user(), $this->receiverName);
        } catch (InvalidTransitionException $e) {
            $this->feedbackError = $e->getMessage();
            $this->closeModal();

            return;
        }

        $this->closeModal();
        session()->flash('status', "Penerimaan {$pickup->pickup_number} dikonfirmasi. Alat tercatat di unit.");
    }

    public function markInUse(int $batchId, PickupService $service): void
    {
        $batch = ItemBatch::findOrFail($batchId);
        $this->authorize('markInUse', $batch);

        try {
            $service->markInUse($batch, auth()->user());
        } catch (InvalidTransitionException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        session()->flash('status', "Batch {$batch->public_code} ditandai Sedang Dipakai.");
    }

    public function render()
    {
        $unitId = auth()->user()->unit_id ?? 0;

        $pendingPickups = Pickup::query()
            ->forUnit($unitId)
            ->pendingConfirmation()
            ->with(['dispatchedBy', 'batches.instrumentSet', 'batches.item'])
            ->latest('dispatched_at')
            ->get();

        $unitBatches = ItemBatch::query()
            ->forUnit($unitId)
            ->whereIn('status', [ItemBatchStatus::InUnit->value, ItemBatchStatus::InUse->value])
            ->with(['instrumentSet', 'item'])
            ->latest('status_changed_at')
            ->get();

        $historyPickups = Pickup::query()
            ->forUnit($unitId)
            ->where('status', PickupStatus::Confirmed)
            ->with(['dispatchedBy', 'confirmedBy'])
            ->withCount('batches')
            ->latest('confirmed_at')
            ->paginate(8);

        return view('livewire.unit.pickup-inbox', [
            'pendingPickups' => $pendingPickups,
            'unitBatches' => $unitBatches,
            'historyPickups' => $historyPickups,
        ]);
    }
}
