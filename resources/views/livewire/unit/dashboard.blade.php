<div wire:poll.15s>
    <x-page-header title="Dashboard Unit"
                   subtitle="Pelacakan langsung status alat unit Anda di CSSD dan penerimaan alat steril.">
        <x-slot:actions>
            <a href="{{ route('unit.orders.create') }}" wire:navigate class="btn-primary">Buat Order Kotor</a>
            <a href="{{ route('unit.pickups') }}" wire:navigate class="btn-secondary">
                Pengambilan ({{ $pendingPickupsCount }})
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($pendingPickupsCount > 0)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-teal-300 bg-teal-50 px-5 py-4">
            <div>
                <div class="text-sm font-semibold text-teal-900">
                    {{ $pendingPickupsCount }} dokumen distribusi menunggu konfirmasi penerimaan
                </div>
                <p class="text-xs text-teal-800">
                    Ada {{ $readyPickupBatchesCount }} batch steril siap diambil atau sedang diantar ke unit Anda.
                </p>
            </div>
            <a href="{{ route('unit.pickups') }}" wire:navigate class="btn-primary">Buka Pengambilan</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Order Berjalan</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">{{ $openOrdersCount }}</div>
            <div class="mt-1 text-xs text-slate-500">Order pengiriman belum selesai</div>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Diproses di CSSD</div>
            <div class="mt-2 text-3xl font-bold text-sky-600">{{ $inProcessCount }}</div>
            <div class="mt-1 text-xs text-slate-500">Zona Kotor &amp; Zona Bersih</div>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Steril / Siap Ambil</div>
            <div class="mt-2 text-3xl font-bold text-emerald-600">{{ $sterileStoredCount + $readyPickupBatchesCount }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $readyPickupBatchesCount }} menunggu konfirmasi terima</div>
        </div>

        <div class="card p-5">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Di Unit</div>
            <div class="mt-2 text-3xl font-bold text-violet-600">{{ $inUnitCount + $inUseCount }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $inUseCount }} sedang dipakai</div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Pelacakan Langsung Alat Unit</h2>
                <p class="mt-0.5 text-xs text-slate-500">Diperbarui otomatis setiap 15 detik.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Alat / Set</th>
                            <th>Order</th>
                            <th>Zona</th>
                            <th>Status</th>
                            <th>Diperbarui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($trackedBatches as $batch)
                            @php($status = $batch->statusEnum())
                            <tr wire:key="track-{{ $batch->id }}">
                                <td>
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                        {{ $batch->public_code }}
                                    </a>
                                </td>
                                <td class="font-medium text-slate-900">
                                    {{ $batch->displayName() }}
                                    <span class="text-xs font-normal text-slate-500">({{ $batch->displayQuantity() }})</span>
                                </td>
                                <td class="font-mono text-xs text-slate-500">
                                    {{ $batch->currentDeliveryOrder?->order_number ?? '—' }}
                                </td>
                                <td><x-state-pill :state="$status->zone()" /></td>
                                <td><x-state-pill :state="$status" /></td>
                                <td class="text-xs text-slate-500">{{ $batch->status_changed_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <x-empty-state colspan="6"
                                           title="Belum ada alat yang sedang dilacak"
                                           description="Buat order pengiriman alat kotor untuk memulai pelacakan." />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Order Aktif</h2>
                <a href="{{ route('unit.orders') }}" wire:navigate class="text-xs font-medium text-teal-700 hover:underline">
                    Semua &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($openOrders as $order)
                    <a href="{{ route('unit.orders.show', $order) }}" wire:navigate
                       class="block px-5 py-3.5 transition hover:bg-slate-50">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-slate-800">{{ $order->order_number }}</span>
                            <x-state-pill :state="$order->status" />
                        </div>
                        <div class="mt-1 text-xs text-slate-500">
                            {{ $order->sent_at->format('d/m H:i') }} &middot; {{ $order->box_count }} box
                        </div>
                    </a>
                @empty
                    <div class="p-5">
                        <x-empty-state title="Semua order sudah selesai" />
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
