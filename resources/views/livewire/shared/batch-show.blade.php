<div>
    <x-page-header :title="'Batch ' . $batch->public_code"
                   :subtitle="$batch->displayName() . ' · ' . $batch->displayQuantity() . ' · ' . $batch->originUnit->name">
        <x-slot:actions>
            <x-state-pill :state="$status->zone()" />
            <x-state-pill :state="$status" />
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5">
        <x-cssd-flow-strip :active-stage="$status->flowStage()" />
    </div>

    @if ($batch->supersessionsAsOld->isNotEmpty())
        @php($sup = $batch->supersessionsAsOld->first())
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950" role="status">
            <div class="font-semibold">Barcode ini telah diganti ({{ $sup->reason ?: 'Tanpa keterangan' }})</div>
            @if ($sup->newBatch)
                <p class="mt-1">
                    Lacak barcode penggantinya:
                    <a href="{{ route('batches.show', $sup->newBatch) }}" wire:navigate
                       class="font-mono font-semibold text-brand-ink underline">
                        {{ $sup->newBatch->public_code }}
                    </a>
                </p>
            @endif
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card overflow-hidden">
                <div class="border-b border-border-hairline px-5 py-4">
                    <h2 class="text-base font-semibold text-ink-primary">Jejak audit &amp; perpindahan status</h2>
                </div>

                <div class="divide-y divide-border-hairline/70">
                    @forelse ($batch->events as $event)
                        <div wire:key="ev-{{ $event->id }}" class="flex flex-wrap items-start justify-between gap-4 px-5 py-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-sm">
                                    @if ($event->from_status)
                                        <span class="text-ink-muted">{{ $event->from_status->label() }}</span>
                                        <span class="text-ink-muted" aria-hidden="true">/</span>
                                    @endif
                                    <x-state-pill :state="$event->to_status" />
                                    @if ($event->is_admin_override)
                                        <span class="rounded-md bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800 ring-1 ring-inset ring-red-300">
                                            Override Admin
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-ink-secondary">
                                    Oleh <span class="font-medium text-ink-primary">{{ $event->actorName() }}</span>
                                    @if ($event->stationLabel())
                                        · Stasiun {{ $event->stationLabel() }}
                                    @endif
                                    · Input: {{ $event->input_method->label() }}
                                </div>
                                @if ($event->note)
                                    <p class="text-xs text-ink-muted">Catatan: {{ $event->note }}</p>
                                @endif
                            </div>

                            <div class="stat-num shrink-0 text-right text-xs text-ink-muted">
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
                    <h2 class="text-sm font-semibold text-ink-primary">Berasal dari barcode sebelumnya</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($batch->supersessionsAsNew as $oldSup)
                            @if ($oldSup->oldBatch)
                                <a href="{{ route('batches.show', $oldSup->oldBatch) }}" wire:navigate
                                   class="inline-flex min-h-11 items-center rounded-lg border border-border-control bg-surface-subtle px-3 py-1.5 font-mono text-xs font-semibold text-ink-primary transition-colors duration-150 hover:border-brand hover:text-brand">
                                    {{ $oldSup->oldBatch->public_code }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($batch->instrumentSet && $batch->instrumentSet->items->isNotEmpty())
                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Komposisi set: {{ $batch->instrumentSet->name }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama alat</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batch->instrumentSet->items as $setItem)
                                    <tr>
                                        <td class="font-mono text-xs text-ink-muted">{{ $setItem->code }}</td>
                                        <td class="font-medium text-ink-primary">{{ $setItem->name }}</td>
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
                <x-brand-logo variant="footer" />
                <img src="{{ $qrDataUri }}" alt="Kode QR batch {{ $batch->public_code }}" width="128" height="128" class="mt-3 h-32 w-32">
                <div class="mt-3 font-mono text-base font-semibold text-ink-primary">{{ $batch->public_code }}</div>
                <div class="text-xs text-ink-muted">{{ $batch->batch_type->label() }}</div>
            </div>

            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-ink-primary">Informasi batch</h2>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Unit asal</dt>
                        <dd class="text-right font-medium text-ink-primary">{{ $batch->originUnit->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Jumlah</dt>
                        <dd class="stat-num text-right font-medium text-ink-primary">{{ $batch->displayQuantity() }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Order asal</dt>
                        <dd class="text-right font-mono text-xs font-medium text-ink-primary">
                            {{ $batch->currentDeliveryOrder?->order_number ?? '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Terakhir berubah</dt>
                        <dd class="stat-num text-right font-mono text-xs text-ink-secondary">
                            {{ $batch->status_changed_at?->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($batch->pickups->isNotEmpty())
                <div class="card p-5">
                    <h2 class="mb-3 text-sm font-semibold text-ink-primary">Riwayat distribusi</h2>
                    <div class="space-y-3">
                        @foreach ($batch->pickups as $pickup)
                            <div class="rounded-lg border border-border-hairline bg-surface-subtle/50 p-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-semibold text-ink-primary">{{ $pickup->pickup_number }}</span>
                                    <x-state-pill :state="$pickup->status" />
                                </div>
                                <div class="stat-num mt-1 text-ink-secondary">
                                    {{ $pickup->delivery_method->label() }} · {{ $pickup->dispatched_at->format('d/m H:i') }}
                                </div>
                                @if ($pickup->confirmed_at)
                                    <div class="stat-num mt-0.5 text-emerald-900">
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
