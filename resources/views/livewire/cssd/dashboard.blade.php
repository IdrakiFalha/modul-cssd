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

    <div class="card mt-5 divide-y divide-border-hairline overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5">
            <h2 class="text-sm font-semibold text-ink-primary">Akses cepat stasiun scan</h2>
            <span class="text-xs text-ink-muted">Angka di samping nama menunjukkan batch yang siap dipindai</span>
        </div>

        <div class="grid gap-3 px-5 py-3.5 sm:grid-cols-[150px_1fr] sm:items-center">
            <div class="inline-flex items-center gap-2 text-xs font-medium text-ink-secondary">
                <span class="h-2 w-2 shrink-0 rounded-full bg-amber-600" aria-hidden="true"></span>
                Zona Kotor
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($dirtyStations as $station)
                    @php
                        $waiting = $stationWaitingCounts[$station->value] ?? 0;
                    @endphp
                    <a href="{{ route('cssd.scan', ['stasiun' => $station->value]) }}" wire:navigate
                       class="card-interactive inline-flex min-h-11 items-center gap-2 rounded-lg border border-border-hairline bg-[#f6fbff] px-3 py-1.5 text-sm font-medium text-ink-primary hover:bg-white">
                        <span>{{ $station->label() }}</span>
                        @if ($waiting > 0)
                            <span class="stat-num rounded-md bg-amber-50 px-1.5 py-0.5 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-300">
                                {{ $waiting }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid gap-3 px-5 py-3.5 sm:grid-cols-[150px_1fr] sm:items-center">
            <div class="inline-flex items-center gap-2 text-xs font-medium text-ink-secondary">
                <span class="h-2 w-2 shrink-0 rounded-full bg-sky-700" aria-hidden="true"></span>
                Zona Bersih &amp; Steril
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($cleanStations as $station)
                    @php
                        $waiting = $stationWaitingCounts[$station->value] ?? 0;
                    @endphp
                    <a href="{{ route('cssd.scan', ['stasiun' => $station->value]) }}" wire:navigate
                       class="card-interactive inline-flex min-h-11 items-center gap-2 rounded-lg border border-border-hairline bg-[#f6fbff] px-3 py-1.5 text-sm font-medium text-ink-primary hover:bg-white">
                        <span>{{ $station->label() }}</span>
                        @if ($waiting > 0)
                            <span class="stat-num rounded-md bg-sky-50 px-1.5 py-0.5 text-xs font-semibold text-sky-900 ring-1 ring-inset ring-sky-300">
                                {{ $waiting }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Order menunggu pendataan</h2>
                <a href="{{ route('cssd.orders') }}" wire:navigate class="link-draw inline-flex min-h-11 items-center text-sm font-medium text-brand">
                    Lihat antrean lengkap
                </a>
            </div>

            @if ($awaitingOrders->isEmpty())
                <div class="px-5 py-10 text-center">
                    <div class="text-sm font-medium text-ink-primary">Tidak ada order menunggu pendataan</div>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-ink-secondary">
                        Semua kiriman alat kotor dari unit sudah didata.
                    </p>
                </div>
            @else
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
                            @foreach ($awaitingOrders as $order)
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
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Pemindaian &amp; aktivitas terakhir</h2>
            </div>

            @if ($recentEvents->isEmpty())
                <div class="px-5 py-10 text-center">
                    <div class="text-sm font-medium text-ink-primary">Belum ada aktivitas scan</div>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-ink-secondary">
                        Mulai pemindaian label QR di Stasiun Scan untuk mencatat perpindahan.
                    </p>
                </div>
            @else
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
                            @foreach ($recentEvents as $event)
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
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
