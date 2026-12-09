<div wire:poll.15s>
    <x-page-header title="Dashboard CSSD"
                   subtitle="Pantauan antrean pendataan, beban kerja tiap zona, dan akses cepat stasiun scan">
        <x-slot:actions>
            <a href="{{ route('cssd.scan') }}" wire:navigate class="btn-primary">Buka Stasiun Scan</a>
            <a href="{{ route('cssd.distribution') }}" wire:navigate class="btn-secondary">Distribusi</a>
        </x-slot:actions>
    </x-page-header>

    @if ($awaitingIntakeCount > 0)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4" role="status">
            <div>
                <div class="stat-num text-sm font-semibold text-amber-950">
                    {{ $awaitingIntakeCount }} order unit menunggu pendataan fisik
                </div>
                <p class="mt-0.5 text-sm text-amber-900">
                    Lakukan pendataan isi kiriman agar label QR tercetak dan unit dapat memantau status alatnya.
                </p>
            </div>
            <a href="{{ route('cssd.orders') }}" wire:navigate class="btn-primary shrink-0">Buka Order Masuk</a>
        </div>
    @endif

    <x-cssd-flow-strip :counts="$flowCounts" :notes="[
        'dirty' => $dirtyCount . ' batch masuk, cuci, pengeringan, atau cek kebersihan',
        'clean' => $cleanCount . ' batch siap kemas, pengemasan, sterilisasi, atau cek steril',
        'sterile' => $sterileStoredCount . ' siap distribusi · ' . $pendingPickupsCount . ' pickup menunggu unit',
        'unit' => 'Tercatat diterima dan dipakai unit',
    ]" />

    <div class="card mt-5 space-y-4 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-ink-primary">Stasiun scan cepat</h2>
            <span class="text-xs text-ink-muted">Pilih stasiun kerja untuk langsung memindai label QR</span>
        </div>

        <div>
            <div class="mb-2 text-xs font-semibold text-ink-secondary">Zona Kotor</div>
            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($dirtyStations as $station)
                    <a href="{{ route('cssd.scan', ['stasiun' => $station->value]) }}" wire:navigate
                       class="flex min-h-11 flex-col justify-between rounded-lg border border-border-hairline bg-surface-card p-3.5 transition-colors duration-150 hover:border-brand hover:bg-brand-tint/40">
                        <div>
                            <div class="text-sm font-semibold text-ink-primary">{{ $station->label() }}</div>
                            <p class="mt-1 text-xs text-ink-secondary">{{ $station->description() }}</p>
                        </div>
                        <div class="mt-2.5">
                            <x-state-pill :state="$station->zone()" />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div>
            <div class="mb-2 text-xs font-semibold text-ink-secondary">Zona Bersih &amp; Steril</div>
            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($cleanStations as $station)
                    <a href="{{ route('cssd.scan', ['stasiun' => $station->value]) }}" wire:navigate
                       class="flex min-h-11 flex-col justify-between rounded-lg border border-border-hairline bg-surface-card p-3.5 transition-colors duration-150 hover:border-brand hover:bg-brand-tint/40">
                        <div>
                            <div class="text-sm font-semibold text-ink-primary">{{ $station->label() }}</div>
                            <p class="mt-1 text-xs text-ink-secondary">{{ $station->description() }}</p>
                        </div>
                        <div class="mt-2.5">
                            <x-state-pill :state="$station->zone()" />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Order menunggu pendataan</h2>
                <a href="{{ route('cssd.orders') }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-medium text-brand hover:underline">
                    Lihat antrean lengkap
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>No. order</th>
                            <th>Unit</th>
                            <th>Box</th>
                            <th>Jam kirim</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($awaitingOrders as $order)
                            <tr wire:key="await-{{ $order->id }}">
                                <td class="font-mono text-xs font-semibold text-ink-primary">{{ $order->order_number }}</td>
                                <td class="font-medium text-ink-primary">{{ $order->originUnit->name }}</td>
                                <td>{{ $order->box_count }}</td>
                                <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $order->sent_at->format('d/m H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('cssd.orders.show', $order) }}" wire:navigate class="btn-secondary">
                                        Data Isi
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state colspan="5"
                                           title="Tidak ada order menunggu pendataan"
                                           description="Semua kiriman alat kotor dari unit sudah didata." />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Pemindaian &amp; aktivitas terakhir</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Kode batch</th>
                            <th>Status baru</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentEvents as $event)
                            <tr wire:key="cssd-ev-{{ $event->id }}">
                                <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $event->occurred_at?->format('H:i:s') }}</td>
                                <td>
                                    <a href="{{ route('batches.show', $event->item_batch_id) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-brand hover:underline">
                                        {{ $event->itemBatch?->public_code }}
                                    </a>
                                </td>
                                <td><x-state-pill :state="$event->to_status" /></td>
                                <td class="text-xs text-ink-secondary">{{ $event->actorName() }}</td>
                            </tr>
                        @empty
                            <x-empty-state colspan="4"
                                           title="Belum ada aktivitas scan"
                                           description="Mulai pemindaian label QR di Stasiun Scan untuk mencatat perpindahan." />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
