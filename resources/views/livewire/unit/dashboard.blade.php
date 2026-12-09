<div wire:poll.15s>
    <x-page-header title="Dashboard Unit"
                   subtitle="Pelacakan langsung status alat unit Anda di CSSD dan penerimaan alat steril">
        <x-slot:actions>
            <a href="{{ route('unit.orders.create') }}" wire:navigate class="btn-primary">Buat Order Kotor</a>
            <a href="{{ route('unit.pickups') }}" wire:navigate class="btn-secondary">
                Pengambilan ({{ $pendingPickupsCount }})
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($pendingPickupsCount > 0)
        <div role="status" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-teal-400 bg-brand-tint px-5 py-4">
            <div>
                <div class="stat-num text-sm font-semibold text-brand-ink">
                    {{ $pendingPickupsCount }} dokumen distribusi menunggu konfirmasi penerimaan
                </div>
                <p class="mt-0.5 text-sm text-ink-secondary">
                    Ada {{ $readyPickupBatchesCount }} batch steril siap diambil atau sedang diantar ke unit Anda.
                </p>
            </div>
            <a href="{{ route('unit.pickups') }}" wire:navigate class="btn-primary shrink-0">Buka Pengambilan</a>
        </div>
    @endif

    <div class="card p-4">
        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative overflow-hidden rounded-lg border border-border-hairline bg-surface-card px-4 py-3">
                <span class="absolute inset-x-0 top-0 h-1 bg-slate-400" aria-hidden="true"></span>
                <dt class="pt-0.5 text-xs font-medium text-ink-secondary">Order berjalan</dt>
                <dd class="stat-num mt-1.5 text-2xl font-medium text-ink-primary">{{ $openOrdersCount }}</dd>
                <dd class="mt-0.5 text-xs text-ink-muted">Order pengiriman belum selesai</dd>
            </div>

            <div class="relative overflow-hidden rounded-lg border border-border-hairline bg-surface-card px-4 py-3">
                <span class="absolute inset-x-0 top-0 h-1 bg-sky-700" aria-hidden="true"></span>
                <dt class="pt-0.5 text-xs font-medium text-ink-secondary">Diproses di CSSD</dt>
                <dd class="stat-num mt-1.5 text-2xl font-medium text-ink-primary">{{ $inProcessCount }}</dd>
                <dd class="mt-0.5 text-xs text-ink-muted">Zona Kotor dan Zona Bersih</dd>
            </div>

            <div class="relative overflow-hidden rounded-lg border border-border-hairline bg-surface-card px-4 py-3">
                <span class="absolute inset-x-0 top-0 h-1 bg-brand" aria-hidden="true"></span>
                <dt class="pt-0.5 text-xs font-medium text-ink-secondary">Steril / siap ambil</dt>
                <dd class="stat-num mt-1.5 text-2xl font-medium text-ink-primary">{{ $sterileStoredCount + $readyPickupBatchesCount }}</dd>
                <dd class="stat-num mt-0.5 text-xs text-ink-muted">{{ $readyPickupBatchesCount }} menunggu konfirmasi terima</dd>
            </div>

            <div class="relative overflow-hidden rounded-lg border border-border-hairline bg-surface-card px-4 py-3">
                <span class="absolute inset-x-0 top-0 h-1 bg-emerald-700" aria-hidden="true"></span>
                <dt class="pt-0.5 text-xs font-medium text-ink-secondary">Tersedia di unit</dt>
                <dd class="stat-num mt-1.5 text-2xl font-medium text-ink-primary">{{ $inUnitCount + $inUseCount }}</dd>
                <dd class="stat-num mt-0.5 text-xs text-ink-muted">{{ $inUseCount }} sedang dipakai tindakan</dd>
            </div>
        </dl>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Pelacakan langsung alat unit</h2>
                <p class="mt-0.5 text-xs text-ink-muted">Diperbarui otomatis setiap 15 detik.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Alat / set</th>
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
                                       class="font-mono text-xs font-semibold text-brand hover:underline">
                                        {{ $batch->public_code }}
                                    </a>
                                </td>
                                <td class="font-medium text-ink-primary">
                                    {{ $batch->displayName() }}
                                    <span class="text-xs font-normal text-ink-muted">({{ $batch->displayQuantity() }})</span>
                                </td>
                                <td class="font-mono text-xs text-ink-muted">
                                    {{ $batch->currentDeliveryOrder?->order_number ?? '-' }}
                                </td>
                                <td><x-state-pill :state="$status->zone()" /></td>
                                <td><x-state-pill :state="$status" /></td>
                                <td class="text-xs text-ink-muted">{{ $batch->status_changed_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <x-empty-state colspan="6"
                                           title="Belum ada alat yang sedang dilacak"
                                           description="Buat order pengiriman alat kotor untuk memulai pelacakan.">
                                <x-slot:actions>
                                    <a href="{{ route('unit.orders.create') }}" wire:navigate class="btn-primary">Buat Order Kotor</a>
                                </x-slot:actions>
                            </x-empty-state>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Order aktif</h2>
                <a href="{{ route('unit.orders') }}" wire:navigate class="inline-flex min-h-11 items-center text-sm font-medium text-brand hover:underline">
                    Semua order
                </a>
            </div>

            <div class="divide-y divide-border-hairline/70">
                @forelse ($openOrders as $order)
                    <a href="{{ route('unit.orders.show', $order) }}" wire:navigate
                       class="block px-5 py-3.5 transition-colors duration-150 hover:bg-surface-subtle">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-ink-primary">{{ $order->order_number }}</span>
                            <x-state-pill :state="$order->status" />
                        </div>
                        <div class="stat-num mt-1 text-xs text-ink-muted">
                            {{ $order->sent_at->format('d/m H:i') }} · {{ $order->box_count }} box
                        </div>
                    </a>
                @empty
                    <div class="p-5">
                        <x-empty-state title="Semua order sudah selesai"
                                       description="Tidak ada pengiriman aktif yang sedang diproses CSSD." />
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
