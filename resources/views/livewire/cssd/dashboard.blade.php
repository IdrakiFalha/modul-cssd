<div wire:poll.15s>
    <x-page-header title="Dashboard CSSD"
                   subtitle="Pantauan antrean pendataan, beban kerja tiap zona, dan akses cepat stasiun scan.">
        <x-slot:actions>
            <a href="{{ route('cssd.scan') }}" wire:navigate class="btn-primary">Buka Stasiun Scan</a>
            <a href="{{ route('cssd.distribution') }}" wire:navigate class="btn-secondary">Distribusi</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Menunggu Pendataan</div>
            <div class="mt-2 text-3xl font-bold text-amber-600">{{ $awaitingIntakeCount }}</div>
            <div class="mt-1 text-xs text-slate-500">Order unit belum didata fisik</div>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Zona Kotor</div>
            <div class="mt-2 text-3xl font-bold text-red-600">{{ $dirtyCount }}</div>
            <div class="mt-1 text-xs text-slate-500">Masuk / Cuci / Pengeringan</div>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Zona Bersih</div>
            <div class="mt-2 text-3xl font-bold text-sky-600">{{ $cleanCount }}</div>
            <div class="mt-1 text-xs text-slate-500">Pengemasan &amp; Mesin Sterilisasi</div>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Siap Distribusi</div>
            <div class="mt-2 text-3xl font-bold text-emerald-600">{{ $sterileStoredCount }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $pendingPickupsCount }} pickup menunggu konfirmasi unit</div>
        </div>
    </div>

    <div class="card mt-5 p-5">
        <h2 class="text-sm font-semibold text-slate-900">Stasiun Scan Cepat</h2>
        <div class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($stations as $station)
                <a href="{{ route('cssd.scan', ['stasiun' => $station->value]) }}" wire:navigate
                   class="rounded-lg border border-slate-200 p-3 transition hover:border-teal-400 hover:bg-teal-50/40">
                    <div class="text-sm font-semibold text-slate-900">{{ $station->label() }}</div>
                    <div class="mt-1 text-xs text-slate-500">{{ $station->description() }}</div>
                </a>
            @endforeach
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Order Menunggu Pendataan</h2>
                <a href="{{ route('cssd.orders') }}" wire:navigate class="text-xs font-medium text-teal-700 hover:underline">
                    Antrean Lengkap &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Unit</th>
                            <th>Box</th>
                            <th>Jam Kirim</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($awaitingOrders as $order)
                            <tr wire:key="await-{{ $order->id }}">
                                <td class="font-mono text-xs font-semibold text-slate-800">{{ $order->order_number }}</td>
                                <td class="font-medium text-slate-900">{{ $order->originUnit->name }}</td>
                                <td>{{ $order->box_count }}</td>
                                <td class="text-xs text-slate-500">{{ $order->sent_at->format('d/m H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('cssd.orders.show', $order) }}" wire:navigate class="text-xs font-semibold text-teal-700 hover:underline">
                                        Data
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state colspan="5" title="Tidak ada order menunggu pendataan" />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Pemindaian &amp; Aktivitas Terakhir</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Kode</th>
                            <th>Status Baru</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentEvents as $event)
                            <tr wire:key="cssd-ev-{{ $event->id }}">
                                <td class="text-xs text-slate-500">{{ $event->occurred_at?->format('H:i:s') }}</td>
                                <td>
                                    <a href="{{ route('batches.show', $event->item_batch_id) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                        {{ $event->itemBatch?->public_code }}
                                    </a>
                                </td>
                                <td><x-state-pill :state="$event->to_status" /></td>
                                <td class="text-xs text-slate-600">{{ $event->actorName() }}</td>
                            </tr>
                        @empty
                            <x-empty-state colspan="4" title="Belum ada aktivitas scan" />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
