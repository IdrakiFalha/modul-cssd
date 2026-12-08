<?php

namespace App\Livewire\Cssd;

use App\Enums\DeliveryMethod;
use App\Enums\ItemBatchStatus;
use App\Enums\UnitType;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Models\Pickup;
use App\Models\Unit;
use App\Services\PickupService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Distribution extends Component
{
    use WithPagination;

    #[Url(as: 'unit', keep: false)]
    public string $unitId = '';

    /** @var array<int, string> */
    public array $selectedBatchIds = [];

    public string $deliveryMethod = DeliveryMethod::UnitPickup->value;

    public string $notes = '';

    public ?string $feedbackError = null;

    public function updatedUnitId(): void
    {
        $this->selectedBatchIds = [];
        $this->feedbackError = null;
        $this->resetErrorBag();
    }

    public function selectAllForUnit(): void
    {
        if ($this->unitId === '') {
            return;
        }

        $this->selectedBatchIds = ItemBatch::query()
            ->where('origin_unit_id', (int) $this->unitId)
            ->where('status', ItemBatchStatus::SterileStored->value)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectedBatchIds = [];
    }

    public function dispatchPickup(PickupService $service): void
    {
        $this->authorize('create', Pickup::class);
        $this->feedbackError = null;

        $validated = $this->validate([
            'unitId' => ['required', 'integer', 'exists:units,id'],
            'selectedBatchIds' => ['required', 'array', 'min:1'],
            'selectedBatchIds.*' => ['integer', 'exists:item_batches,id'],
            'deliveryMethod' => ['required', 'in:'.implode(',', array_column(DeliveryMethod::cases(), 'value'))],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'unitId.required' => 'Pilih unit tujuan distribusi terlebih dahulu.',
            'selectedBatchIds.required' => 'Pilih minimal satu batch steril untuk didistribusikan.',
            'selectedBatchIds.min' => 'Pilih minimal satu batch steril untuk didistribusikan.',
        ]);

        try {
            $pickup = $service->dispatch(
                (int) $validated['unitId'],
                array_map('intval', $validated['selectedBatchIds']),
                DeliveryMethod::from($validated['deliveryMethod']),
                auth()->user(),
                $validated['notes'] ?? null,
            );
        } catch (InvalidTransitionException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        $this->selectedBatchIds = [];
        $this->notes = '';
        session()->flash('status', "Distribusi {$pickup->pickup_number} berhasil dibuat dan notifikasi dikirim ke unit.");
    }

    public function render()
    {
        $units = Unit::query()
            ->active()
            ->where('type', '!=', UnitType::Cssd)
            ->orderBy('name')
            ->withCount([
                'batches as sterile_ready_count' => fn ($q) => $q->where('status', ItemBatchStatus::SterileStored->value),
            ])
            ->get();

        // Jika unit belum dipilih dan ada unit yang punya stok steril, pilih otomatis unit pertama.
        if ($this->unitId === '' && ($firstReady = $units->firstWhere('sterile_ready_count', '>', 0))) {
            $this->unitId = (string) $firstReady->id;
        }

        $readyBatches = $this->unitId !== ''
            ? ItemBatch::query()
                ->with(['instrumentSet', 'item', 'currentDeliveryOrder'])
                ->where('origin_unit_id', (int) $this->unitId)
                ->where('status', ItemBatchStatus::SterileStored->value)
                ->latest('status_changed_at')
                ->get()
            : collect();

        $pickups = Pickup::query()
            ->with(['unit', 'dispatchedBy', 'confirmedBy'])
            ->withCount('batches')
            ->latest('dispatched_at')
            ->paginate(10);

        return view('livewire.cssd.distribution', [
            'units' => $units,
            'readyBatches' => $readyBatches,
            'pickups' => $pickups,
            'deliveryMethods' => DeliveryMethod::options(),
        ]);
    }
}
