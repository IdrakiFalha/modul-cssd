<?php

namespace App\Livewire\Cssd;

use App\Enums\ItemBatchStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\InstrumentSet;
use App\Models\ItemBatch;
use App\Services\BarcodeReplacementService;
use App\Services\PublicCodeGenerator;
use Livewire\Component;

/**
 * Ganti barcode: cetak ulang label rusak/hilang, atau rakit beberapa batch
 * bersih menjadi satu set. Kode lama dimasukkan dengan scanner fisik atau diketik.
 */
class BarcodeReplacement extends Component
{
    public const MODE_REPRINT = 'reprint';

    public const MODE_ASSEMBLE = 'assemble';

    public string $mode = self::MODE_REPRINT;

    public string $codeInput = '';

    /** @var array<int, string> */
    public array $oldCodes = [];

    public string $instrumentSetId = '';

    public string $reason = '';

    public ?string $newCode = null;

    public function updatedMode(): void
    {
        $this->resetErrorBag();

        // Cetak ulang hanya untuk satu barcode.
        if ($this->mode === self::MODE_REPRINT && count($this->oldCodes) > 1) {
            $this->oldCodes = array_slice($this->oldCodes, 0, 1);
        }
    }

    public function addCode(): void
    {
        $this->resetErrorBag('codeInput');
        $code = PublicCodeGenerator::normalize($this->codeInput);
        $this->codeInput = '';

        if ($code === '') {
            return;
        }

        if (in_array($code, $this->oldCodes, true)) {
            $this->addError('codeInput', "{$code} sudah ada di daftar.");

            return;
        }

        if ($this->mode === self::MODE_REPRINT && $this->oldCodes !== []) {
            $this->addError('codeInput', 'Cetak ulang hanya untuk satu barcode. Hapus yang lama atau pilih mode Rakit Set.');

            return;
        }

        $batch = ItemBatch::query()->where('public_code', $code)->first();

        if (! $batch) {
            $this->addError('codeInput', "Kode {$code} tidak ditemukan.");

            return;
        }

        $status = ItemBatchStatus::from($batch->status);

        if ($status->isTerminal()) {
            $this->addError('codeInput', "{$code} sudah tidak beredar ({$status->label()}).");

            return;
        }

        $first = $this->oldCodes === [] ? null : ItemBatch::where('public_code', $this->oldCodes[0])->first();

        if ($first && ($first->status !== $batch->status || $first->origin_unit_id !== $batch->origin_unit_id)) {
            $this->addError('codeInput', 'Barcode yang digabung harus di tahap yang sama dan dari unit asal yang sama.');

            return;
        }

        $this->oldCodes[] = $code;
    }

    public function removeCode(int $index): void
    {
        unset($this->oldCodes[$index]);
        $this->oldCodes = array_values($this->oldCodes);
    }

    public function dismissResult(): void
    {
        $this->newCode = null;
    }

    public function save(BarcodeReplacementService $service): void
    {
        $this->resetErrorBag();
        $this->newCode = null;

        $rules = [
            'oldCodes' => ['required', 'array', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];

        if ($this->mode === self::MODE_ASSEMBLE) {
            $rules['instrumentSetId'] = ['required', 'exists:instrument_sets,id'];
        }

        $this->validate($rules, [
            'oldCodes.required' => 'Tambahkan minimal satu barcode lama.',
            'oldCodes.min' => 'Tambahkan minimal satu barcode lama.',
        ], [
            'reason' => 'alasan',
            'instrumentSetId' => 'set alat',
        ]);

        try {
            $new = $this->mode === self::MODE_ASSEMBLE
                ? $service->assembleSet($this->oldCodes, (int) $this->instrumentSetId, auth()->user(), $this->reason)
                : $service->reprint($this->oldCodes[0], auth()->user(), $this->reason);
        } catch (InvalidTransitionException $e) {
            $this->addError('oldCodes', $e->getMessage());

            return;
        }

        $this->newCode = $new->public_code;
        $this->oldCodes = [];
        $this->reason = '';
        $this->instrumentSetId = '';
    }

    public function render()
    {
        return view('livewire.cssd.barcode-replacement', [
            'batches' => $this->oldCodes === []
                ? collect()
                : ItemBatch::query()
                    ->with(['instrumentSet', 'item', 'originUnit'])
                    ->whereIn('public_code', $this->oldCodes)
                    ->get()
                    ->sortBy(fn (ItemBatch $b) => array_search($b->public_code, $this->oldCodes, true))
                    ->values(),
            'setOptions' => InstrumentSet::active()->orderBy('name')->get(['id', 'code', 'name']),
            'modes' => [self::MODE_REPRINT => 'Cetak Ulang Label', self::MODE_ASSEMBLE => 'Rakit Jadi Set'],
        ]);
    }
}
