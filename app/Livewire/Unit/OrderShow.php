<?php

namespace App\Livewire\Unit;

use App\Models\DeliveryOrder;
use App\Services\DeliveryOrderService;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderShow extends Component
{
    public DeliveryOrder $order;

    public string $cancelReason = '';

    public bool $showCancel = false;

    public function mount(DeliveryOrder $order): void
    {
        $this->authorize('view', $order);
        $this->order = $order;
    }

    public function cancel(DeliveryOrderService $service): void
    {
        $this->authorize('cancel', $this->order);

        $this->validate([
            'cancelReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['cancelReason' => 'alasan pembatalan']);

        $service->cancel($this->order, auth()->user(), $this->cancelReason);

        $this->showCancel = false;
        $this->cancelReason = '';
        $this->resetErrorBag();
        $this->order->refresh();

        session()->flash('status', 'Order dibatalkan.');
    }

    #[On('close-modal')]
    public function closeModal(): void
    {
        $this->showCancel = false;
        $this->resetErrorBag();
    }

    public function render()
    {
        $this->order->load(['originUnit', 'submittedBy', 'intakeRecordedBy', 'events.actor']);

        $showDetails = $this->order->detailVisibleToUnit();

        $recordedLines = $showDetails
            ? $this->order->lines()->with(['instrumentSet', 'item', 'recordedBy'])->get()
            : collect();

        $batches = $showDetails
            ? $this->order->itemBatches()->with(['instrumentSet', 'item'])->orderBy('public_code')->get()
            : collect();

        return view('livewire.unit.order-show', [
            'recordedLines' => $recordedLines,
            'batches' => $batches,
        ]);
    }
}
