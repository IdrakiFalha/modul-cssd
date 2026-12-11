<div>
    <div class="print:hidden">
        <x-page-header title="Cetak Label QR" subtitle="Tempelkan label pada kemasan alat sebelum masuk sterilisasi">
            <x-slot:actions>
                <button type="button" onclick="window.print()" class="btn-primary">Cetak Lembar Label</button>
            </x-slot:actions>
        </x-page-header>

        <div class="card mb-5 flex flex-wrap items-center gap-3 p-4">
            <div class="w-full sm:max-w-sm">
                <label for="label-order" class="sr-only">Filter berdasarkan nomor order</label>
                <select id="label-order" wire:model.live="orderId" class="field-input">
                    <option value="">Semua order</option>
                    @foreach ($orderOptions as $order)
                        <option value="{{ $order->id }}">{{ $order->order_number }} - {{ $order->originUnit->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:max-w-xs">
                <label for="label-search" class="sr-only">Cari kode label</label>
                <input id="label-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off" spellcheck="false"
                       placeholder="Cari kode label…" class="field-input font-mono">
            </div>

            <span wire:loading wire:target="orderId,search,resetFilters" class="text-xs text-ink-muted" role="status">Menyiapkan label QR…</span>
        </div>

        @if ($batches->isEmpty())
            @if ($orderId !== '' || $search !== '')
                <x-empty-state title="Label tidak ditemukan"
                               description="Tidak ada label yang cocok dengan filter order atau kode label saat ini.">
                    <x-slot:actions>
                        <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Filter</button>
                    </x-slot:actions>
                </x-empty-state>
            @else
                <x-empty-state title="Tidak ada label untuk dicetak"
                               description="Pilih order yang sudah didata atau cari kode label tertentu." />
            @endif
        @else
            <p class="stat-num mb-3 text-sm font-medium text-[#E4F2FE] drop-shadow-[0_1px_1px_rgba(0,28,64,0.35)]">{{ $batches->count() }} label siap cetak.</p>
        @endif
    </div>

    @if ($batches->isNotEmpty())
        <div class="mb-3 hidden items-center justify-between border-b border-slate-400 pb-2 print:flex">
            <div class="flex items-center gap-3">
                <x-brand-logo variant="print" />
                <div>
                    <div class="text-xs font-semibold text-slate-900">Instalasi Sterilisasi Sentral (CSSD)</div>
                    <div class="text-[11px] text-slate-700">Lembar Label QR Alat Medis</div>
                </div>
            </div>
            <div class="stat-num text-right font-mono text-[11px] text-slate-700">
                <div>Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
                <div>Total: {{ $batches->count() }} label</div>
            </div>
        </div>
    @endif

    <div wire:loading wire:target="orderId,search,resetFilters"
         class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 print:hidden"
         role="status" aria-label="Menyiapkan label QR...">
        @for ($i = 0; $i < 8; $i++)
            <div class="card flex flex-col items-center space-y-2.5 p-4">
                <div class="skeleton-shimmer h-3 w-28"></div>
                <div class="skeleton-shimmer h-28 w-28 rounded-lg"></div>
                <div class="skeleton-shimmer h-4 w-24"></div>
                <div class="skeleton-shimmer h-3 w-32"></div>
            </div>
        @endfor
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 print:grid-cols-3 print:gap-2"
         wire:loading.remove wire:target="orderId,search,resetFilters">
        @foreach ($batches as $batch)
            <div wire:key="label-{{ $batch->id }}"
                 class="card-interactive break-inside-avoid rounded-xl border-2 border-slate-900 bg-white p-3 shadow-sm print:rounded-none print:shadow-none">
                <div class="mb-1.5 border-b border-slate-300 pb-1 text-center text-[10px] font-medium text-slate-700">
                    RS Kemenkes Surabaya · CSSD
                </div>

                <div class="flex justify-center">
                    <div class="h-[110px] w-[110px] [&>svg]:h-full [&>svg]:w-full">
                        {!! $qrSvgs[$batch->id] !!}
                    </div>
                </div>

                <div class="mt-2 text-center font-mono text-sm font-semibold tracking-wider text-slate-900" translate="no">
                    {{ $batch->public_code }}
                </div>

                <div class="mt-1 text-center text-xs font-medium leading-tight text-slate-900">
                    {{ $batch->displayName() }}
                </div>

                <div class="stat-num mt-1.5 flex justify-between border-t border-slate-300 pt-1 text-[10px] text-slate-700">
                    <span>{{ $batch->originUnit->code }}</span>
                    <span>{{ $batch->displayQuantity() }}</span>
                </div>

                @if ($batch->currentDeliveryOrder)
                    <div class="text-center font-mono text-[10px] text-slate-700">{{ $batch->currentDeliveryOrder->order_number }}</div>
                @endif
            </div>
        @endforeach
    </div>
</div>

@push('styles')
<style>
    @media print {
        @page { margin: 8mm; }
        nav, header, footer { display: none !important; }
        body { background: white !important; }
    }
</style>
@endpush
