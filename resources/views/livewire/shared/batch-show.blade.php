<div>
    <x-page-header :title="'Batch ' . $batch->public_code"
                   :subtitle="$batch->displayName() . ' · ' . $batch->displayQuantity() . ' · ' . $batch->originUnit->name">
        <x-slot:actions>
            <x-state-pill :state="$status->zone()" />
            <x-state-pill :state="$status" />
        </x-slot:actions>
    </x-page-header>

    @if ($batch->supersessionsAsOld->isNotEmpty())
        @php($sup = $batch->supersessionsAsOld->first())
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <div class="font-semibold">Barcode ini telah diganti ({{ $sup->reason ?: 'Tanpa keterangan' }})</div>
            @if ($sup->newBatch)
                <p class="mt-1">
                    Silakan lacak barcode penggantinya:
                    <a href="{{ route('batches.show', $sup->newBatch) }}" wire:navigate
                       class="font-mono font-bold text-teal-800 underline">
                        {{ $sup->newBatch->public_code }}
                    </a>
                </p>
            @endif
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">Jejak Audit &amp; Perpindahan Status</h2>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($batch->events as $event)
                        <div wire:key="ev-{{ $event->id }}" class="flex items-start justify-between gap-4 px-5 py-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-sm">
                                    @if ($event->from_status)
                                        <span class="text-slate-500">{{ $event->from_status->label() }}</span>
                                        <span class="text-slate-400">&rarr;</span>
                                    @endif
                                    <x-state-pill :state="$event->to_status" />
                                    @if ($event->is_admin_override)
                                        <span class="rounded bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">
                                            Override Admin
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-600">
                                    Oleh <span class="font-medium">{{ $event->actorName() }}</span>
                                    @if ($event->stationLabel())
                                        &middot; Stasiun {{ $event->stationLabel() }}
                                    @endif
                                    &middot; Input: {{ $event->input_method->label() }}
                                </div>
                                @if ($event->note)
                                    <p class="text-xs text-slate-500">Catatan: {{ $event->note }}</p>
                                @endif
                            </div>

                            <div class="shrink-0 text-right text-xs text-slate-500">
                                <div>{{ $event->occurred_at?->format('d/m/Y') }}</div>
                                <div class="font-mono">{{ $event->occurred_at?->format('H:i:s') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="p-5">
                            <x-empty-state title="Belum ada jejak scan tercatat"
                                           description="Batch ini baru didata masuk CSSD dan belum dipindai di stasiun." />
                        </div>
                    @endforelse
                </div>
            </div>

            @if ($batch->supersessionsAsNew->isNotEmpty())
                <div class="card p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Berasal dari Barcode Sebelumnya</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($batch->supersessionsAsNew as $oldSup)
                            @if ($oldSup->oldBatch)
                                <a href="{{ route('batches.show', $oldSup->oldBatch) }}" wire:navigate
                                   class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-mono text-xs font-semibold text-slate-700 hover:border-teal-400">
                                    {{ $oldSup->oldBatch->public_code }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($batch->instrumentSet && $batch->instrumentSet->items->isNotEmpty())
                <div class="card">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-slate-900">Komposisi Set: {{ $batch->instrumentSet->name }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Alat</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batch->instrumentSet->items as $setItem)
                                    <tr>
                                        <td class="font-mono text-xs text-slate-500">{{ $setItem->code }}</td>
                                        <td class="font-medium text-slate-900">{{ $setItem->name }}</td>
                                        <td>{{ $setItem->pivot->quantity }} pcs</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="card flex flex-col items-center p-5 text-center">
                <img src="{{ $qrDataUri }}" alt="QR {{ $batch->public_code }}" class="h-32 w-32">
                <div class="mt-3 font-mono text-base font-bold text-slate-900">{{ $batch->public_code }}</div>
                <div class="text-xs text-slate-500">{{ $batch->batch_type->label() }}</div>
            </div>

            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Informasi Batch</h2>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Unit Asal</dt>
                        <dd class="text-right font-medium text-slate-900">{{ $batch->originUnit->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Jumlah</dt>
                        <dd class="text-right font-medium text-slate-900">{{ $batch->displayQuantity() }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Order Asal</dt>
                        <dd class="text-right font-mono text-xs font-medium text-slate-900">
                            {{ $batch->currentDeliveryOrder?->order_number ?? '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Terakhir Berubah</dt>
                        <dd class="text-right text-xs text-slate-700">
                            {{ $batch->status_changed_at?->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($batch->pickups->isNotEmpty())
                <div class="card p-5">
                    <h2 class="mb-3 text-sm font-semibold text-slate-900">Riwayat Distribusi</h2>
                    <div class="space-y-3">
                        @foreach ($batch->pickups as $pickup)
                            <div class="rounded-lg border border-slate-200 p-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-semibold text-slate-900">{{ $pickup->pickup_number }}</span>
                                    <x-state-pill :state="$pickup->status" />
                                </div>
                                <div class="mt-1 text-slate-500">
                                    {{ $pickup->delivery_method->label() }} &middot; {{ $pickup->dispatched_at->format('d/m H:i') }}
                                </div>
                                @if ($pickup->confirmed_at)
                                    <div class="mt-0.5 text-emerald-700">
                                        Diterima {{ $pickup->receiver_name ?: $pickup->confirmedBy?->name }} ({{ $pickup->confirmed_at->format('d/m H:i') }})
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
