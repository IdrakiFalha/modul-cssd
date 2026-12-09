<?php

namespace App\Livewire\Shared;

use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Services\ItemBatchTransitionService;
use App\Services\QrCodeService;
use Livewire\Attributes\On;
use Livewire\Component;

class BatchShow extends Component
{
    public ItemBatch $batch;

    public bool $showOverrideModal = false;

    public string $targetStatus = '';

    public string $overrideReason = '';

    public ?string $feedbackError = null;

    public function mount(ItemBatch $batch): void
    {
        $this->authorize('view', $batch);
        $this->batch = $batch;
    }

    /**
     * Memindahkan batch ke tahap berikutnya yang sah (termasuk keputusan QC
     * seperti Kemas Ulang atau Cuci Ulang) langsung dari halaman detail.
     */
    public function moveTo(string $targetValue, ItemBatchTransitionService $transitions): void
    {
        $this->authorize('transition', $this->batch);
        $this->feedbackError = null;

        $target = ItemBatchStatus::tryFrom($targetValue);

        if (! $target || ! in_array($target, $this->cssdControllableTransitions(), true)) {
            $this->feedbackError = 'Tahap tujuan tidak valid untuk status batch saat ini.';

            return;
        }

        try {
            $transitions->transition(
                $this->batch,
                $target,
                auth()->user(),
                ScanInputMethod::Manual,
                'detail_batch',
                "Dipindahkan manual ke {$target->label()} dari halaman detail.",
            );
        } catch (InvalidTransitionException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        $this->batch->refresh();
        session()->flash('status', "Status batch {$this->batch->public_code} dipindahkan ke {$target->label()}.");
    }

    public function openOverride(): void
    {
        $this->authorize('override', $this->batch);

        $this->targetStatus = $this->batch->status;
        $this->overrideReason = '';
        $this->feedbackError = null;
        $this->resetErrorBag();
        $this->showOverrideModal = true;
    }

    #[On('close-modal')]
    public function closeModal(): void
    {
        $this->showOverrideModal = false;
        $this->overrideReason = '';
        $this->resetErrorBag();
    }

    public function applyOverride(ItemBatchTransitionService $transitions): void
    {
        $this->authorize('override', $this->batch);

        $validated = $this->validate([
            'targetStatus' => ['required', 'in:'.implode(',', array_column(ItemBatchStatus::cases(), 'value'))],
            'overrideReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'targetStatus.required' => 'Pilih status tujuan.',
            'overrideReason.required' => 'Alasan override wajib diisi untuk jejak audit.',
            'overrideReason.min' => 'Alasan override minimal 5 karakter.',
        ]);

        try {
            $transitions->adminOverride(
                $this->batch,
                ItemBatchStatus::from($validated['targetStatus']),
                auth()->user(),
                $validated['overrideReason'],
            );
        } catch (InvalidTransitionException $e) {
            $this->addError('targetStatus', $e->getMessage());

            return;
        }

        $this->batch->refresh();
        $this->closeModal();
        session()->flash('status', "Status batch {$this->batch->public_code} berhasil dikoreksi dan dicatat sebagai override Admin.");
    }

    /**
     * Transisi operasional yang dikelola langsung oleh petugas CSSD.
     * Distribusi (ReadyForPickup) dan pemakaian unit tetap melalui modulnya masing-masing.
     *
     * @return array<int, ItemBatchStatus>
     */
    private function cssdControllableTransitions(): array
    {
        $blocked = [
            ItemBatchStatus::ReadyForPickup,
            ItemBatchStatus::InUnit,
            ItemBatchStatus::InUse,
        ];

        return array_values(array_filter(
            $this->batch->statusEnum()->allowedTransitions(),
            fn (ItemBatchStatus $s) => ! in_array($s, $blocked, true),
        ));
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
            'events' => $batch->events->sortByDesc('id')->values(),
            'lineage' => $batch->lineage(),
            'availableTransitions' => auth()->user()?->can('transition', $batch)
                ? $this->cssdControllableTransitions()
                : [],
            'statusOptions' => ItemBatchStatus::options(),
            'qrDataUri' => $qr->dataUri($batch->public_code, 130),
        ]);
    }
}
