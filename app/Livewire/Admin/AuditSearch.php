<?php

namespace App\Livewire\Admin;

use App\Enums\ItemBatchStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Models\ItemBatchEvent;
use App\Models\Unit;
use App\Services\ItemBatchTransitionService;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AuditSearch extends Component
{
    use WithPagination;

    #[Url(as: 'q', keep: false)]
    public string $search = '';

    #[Url(as: 'unit', keep: false)]
    public string $filterUnitId = '';

    #[Url(as: 'status', keep: false)]
    public string $filterStatus = '';

    public bool $onlyOverrides = false;

    public bool $showOverrideModal = false;

    public ?int $overrideBatchId = null;

    public string $overrideBatchCode = '';

    public string $targetStatus = '';

    public string $overrideReason = '';

    public ?string $feedbackError = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterUnitId(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedOnlyOverrides(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterUnitId = '';
        $this->filterStatus = '';
        $this->onlyOverrides = false;
        $this->resetPage();
    }

    public function openOverride(int $batchId): void
    {
        $batch = ItemBatch::findOrFail($batchId);
        $this->authorize('override', $batch);

        $this->overrideBatchId = $batch->id;
        $this->overrideBatchCode = $batch->public_code;
        $this->targetStatus = $batch->status;
        $this->overrideReason = '';
        $this->feedbackError = null;
        $this->resetErrorBag();
        $this->showOverrideModal = true;
    }

    #[On('close-modal')]
    public function closeModal(): void
    {
        $this->showOverrideModal = false;
        $this->overrideBatchId = null;
        $this->overrideBatchCode = '';
        $this->overrideReason = '';
        $this->resetErrorBag();
    }

    public function applyOverride(ItemBatchTransitionService $transitions): void
    {
        $validated = $this->validate([
            'targetStatus' => ['required', 'in:'.implode(',', array_column(ItemBatchStatus::cases(), 'value'))],
            'overrideReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'targetStatus.required' => 'Pilih status tujuan.',
            'overrideReason.required' => 'Alasan override wajib diisi untuk jejak audit.',
            'overrideReason.min' => 'Alasan override minimal 5 karakter.',
        ]);

        $batch = ItemBatch::findOrFail($this->overrideBatchId);
        $this->authorize('override', $batch);

        try {
            $transitions->adminOverride(
                $batch,
                ItemBatchStatus::from($validated['targetStatus']),
                auth()->user(),
                $validated['overrideReason'],
            );
        } catch (InvalidTransitionException $e) {
            $this->addError('targetStatus', $e->getMessage());

            return;
        }

        $this->closeModal();
        session()->flash('status', "Status batch {$batch->public_code} berhasil dikoreksi dan dicatat sebagai override Admin.");
    }

    public function render()
    {
        $batches = ItemBatch::query()
            ->with(['instrumentSet', 'item', 'originUnit', 'currentDeliveryOrder'])
            ->when($this->search !== '', function ($q) {
                $term = trim($this->search);
                $q->where(function ($sub) use ($term) {
                    $sub->where('public_code', 'like', "%{$term}%")
                        ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('instrumentSet', fn ($sq) => $sq->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('currentDeliveryOrder', fn ($oq) => $oq->where('order_number', 'like', "%{$term}%"));
                });
            })
            ->when($this->filterUnitId !== '', fn ($q) => $q->where('origin_unit_id', (int) $this->filterUnitId))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->onlyOverrides, fn ($q) => $q->whereHas('events', fn ($eq) => $eq->where('is_admin_override', true)))
            ->latest('status_changed_at')
            ->paginate(12);

        $overrideLogs = ItemBatchEvent::query()
            ->where('is_admin_override', true)
            ->with(['itemBatch', 'actor'])
            ->latest('occurred_at')
            ->limit(10)
            ->get();

        return view('livewire.admin.audit-search', [
            'batches' => $batches,
            'units' => Unit::orderBy('name')->get(),
            'statusOptions' => ItemBatchStatus::options(),
            'overrideLogs' => $overrideLogs,
        ]);
    }
}
