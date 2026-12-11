<?php

namespace App\Livewire\Cssd;

use App\Enums\ItemBatchStatus;
use App\Enums\ScanInputMethod;
use App\Enums\ScanStation as Station;
use App\Exceptions\InvalidTransitionException;
use App\Models\ItemBatch;
use App\Services\ItemBatchTransitionService;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Stasiun scan: semua input (kamera, scanner fisik HID, atau ketik manual)
 * bermuara ke submitCode() sesuai stasiun kerja yang sedang dipilih petugas.
 */
class ScanStation extends Component
{
    private const RECENT_LIMIT = 15;

    #[Url(as: 'stasiun', keep: false)]
    public string $station = '';

    /** @var array{type: string, title: string, message: string, code: string, name: string}|null */
    public ?array $feedback = null;

    /** @var array<int, array{time: string, type: string, code: string, name: string, text: string}> */
    public array $recent = [];

    public function mount(): void
    {
        if (Station::tryFrom($this->station) === null) {
            $this->station = '';
        }
    }

    public function selectStation(string $value): void
    {
        $this->station = Station::tryFrom($value)?->value ?? '';
        $this->feedback = null;
    }

    public function clearRecent(): void
    {
        $this->recent = [];
        $this->feedback = null;
    }

    public function submitCode(string $code, string $method, ItemBatchTransitionService $transitions): void
    {
        $station = Station::tryFrom($this->station);

        if ($station === null) {
            $this->report('error', 'Pilih stasiun dulu', 'Pilih stasiun kerja sebelum memindai label.', $code);

            return;
        }

        try {
            $event = $transitions->scan(
                $code,
                $station,
                auth()->user(),
                ScanInputMethod::tryFrom($method) ?? ScanInputMethod::Manual,
            );
        } catch (InvalidTransitionException $e) {
            $this->report('error', 'Ditolak', $e->getMessage(), $code);

            return;
        }

        $batch = $event->itemBatch()->with(['instrumentSet', 'item', 'originUnit'])->first();
        $name = $batch->displayName().' · '.$batch->displayQuantity().' · '.$batch->originUnit->code;

        // Scan ganda: event yang kembali adalah event lama, tidak ada yang ditulis.
        if (! $event->wasRecentlyCreated) {
            $when = $event->occurred_at?->diffForHumans() ?? 'sebelumnya';
            $who = $event->actor ? $event->actorName() : 'petugas lain';

            $this->report('duplicate', 'Sudah tercatat', "Sudah dipindai di stasiun ini {$when} oleh {$who}. Tidak ada perubahan.", $batch->public_code, $name);

            return;
        }

        $this->report('success', 'Berhasil', "{$event->from_status->label()} → {$event->to_status->label()}", $batch->public_code, $name);
    }

    private function report(string $type, string $title, string $message, string $code, string $name = ''): void
    {
        $code = strtoupper(trim($code));

        $this->feedback = compact('type', 'title', 'message', 'code', 'name');

        array_unshift($this->recent, [
            'time' => now()->format('H:i:s'),
            'type' => $type,
            'code' => $code,
            'name' => $name,
            'text' => $type === 'error' ? $message : $title,
        ]);
        $this->recent = array_slice($this->recent, 0, self::RECENT_LIMIT);

        // Didengar Alpine: bunyi bip, getar, dan fokus ulang ke kolom input.
        $this->dispatch('scan-feedback', type: $type);
    }

    public function render()
    {
        $current = Station::tryFrom($this->station);

        $statusCounts = ItemBatch::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stationWaitingCounts = [];

        foreach (Station::cases() as $station) {
            $waiting = 0;

            foreach ($station->expectedFromStatuses() as $expected) {
                $waiting += (int) ($statusCounts[$expected->value] ?? 0);
            }

            $stationWaitingCounts[$station->value] = $waiting;
        }

        $waitingCount = $current ? ($stationWaitingCounts[$current->value] ?? 0) : 0;
        $atStationCount = $current ? (int) ($statusCounts[$current->targetStatus()->value] ?? 0) : 0;

        return view('livewire.cssd.scan-station', [
            'stations' => Station::cases(),
            'dirtyStations' => Station::dirtyZoneStations(),
            'cleanStations' => Station::cleanAndSterileStations(),
            'stationWaitingCounts' => $stationWaitingCounts,
            'current' => $current,
            'waitingCount' => $waitingCount,
            'atStationCount' => $atStationCount,
        ]);
    }
}
