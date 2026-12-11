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

    <div class="card overflow-hidden">
        <dl class="grid divide-y divide-border-hairline sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
            <div class="px-5 py-4 transition-colors duration-150 hover:bg-white/60 sm:border-b sm:border-r sm:border-border-hairline lg:border-b-0 lg:border-r-0">
                <dt class="text-xs font-medium text-ink-secondary">Order berjalan</dt>
                <dd @class([
                    'stat-num mt-2 text-3xl tracking-tight',
                    'font-semibold text-ink-primary' => $openOrdersCount > 0,
                    'font-normal text-ink-muted' => $openOrdersCount === 0,
                ])>{{ $openOrdersCount }}</dd>
                <dd class="mt-1 text-xs text-ink-muted">Order pengiriman belum selesai</dd>
            </div>

            <div class="px-5 py-4 transition-colors duration-150 hover:bg-white/60 sm:border-b sm:border-border-hairline lg:border-b-0">
                <dt class="text-xs font-medium text-ink-secondary">Diproses di CSSD</dt>
                <dd @class([
                    'stat-num mt-2 text-3xl tracking-tight',
                    'font-semibold text-ink-primary' => $inProcessCount > 0,
                    'font-normal text-ink-muted' => $inProcessCount === 0,
                ])>{{ $inProcessCount }}</dd>
                <dd class="mt-1 text-xs text-ink-muted">Zona Kotor dan Zona Bersih</dd>
            </div>

            <div class="px-5 py-4 transition-colors duration-150 hover:bg-white/60 sm:border-r sm:border-border-hairline lg:border-r-0">
                <dt class="text-xs font-medium text-ink-secondary">Steril / siap ambil</dt>
                <dd @class([
                    'stat-num mt-2 text-3xl tracking-tight',
                    'font-semibold text-brand' => $readyPickupBatchesCount > 0,
                    'font-semibold text-ink-primary' => $readyPickupBatchesCount === 0 && $sterileStoredCount > 0,
                    'font-normal text-ink-muted' => ($sterileStoredCount + $readyPickupBatchesCount) === 0,
                ])>{{ $sterileStoredCount + $readyPickupBatchesCount }}</dd>
                <dd class="stat-num mt-1 text-xs text-ink-muted">{{ $readyPickupBatchesCount }} menunggu konfirmasi terima</dd>
            </div>

            <div class="px-5 py-4 transition-colors duration-150 hover:bg-white/60">
                <dt class="text-xs font-medium text-ink-secondary">Tersedia di unit</dt>
                <dd @class([
                    'stat-num mt-2 text-3xl tracking-tight',
                    'font-semibold text-ink-primary' => ($inUnitCount + $inUseCount) > 0,
                    'font-normal text-ink-muted' => ($inUnitCount + $inUseCount) === 0,
                ])>{{ $inUnitCount + $inUseCount }}</dd>
                <dd class="stat-num mt-1 text-xs text-ink-muted">{{ $inUseCount }} sedang dipakai tindakan</dd>
            </div>
        </dl>
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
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
                            @php
                                $status = $batch->statusEnum();
                                $zone = $status->zone();
                                $zoneDotClass = match ($zone) {
                                    \App\Enums\ZoneBucket::Dirty => 'bg-amber-600',
                                    \App\Enums\ZoneBucket::Clean => 'bg-sky-700',
                                    \App\Enums\ZoneBucket::Sterile => 'bg-brand',
                                    \App\Enums\ZoneBucket::Inactive => 'bg-slate-400',
                                };
                            @endphp
                            <tr wire:key="track-{{ $batch->id }}">
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-brand hover:underline">
                                        {{ $batch->public_code }}
                                    </a>
                                </td>
                                <td class="font-medium text-ink-primary">
                                    {{ $batch->displayName() }}
                                    <span class="whitespace-nowrap text-xs font-normal text-ink-muted">({{ $batch->displayQuantity() }})</span>
                                </td>
                                <td class="whitespace-nowrap font-mono text-xs text-ink-muted">
                                    {{ $batch->currentDeliveryOrder?->order_number ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs text-ink-secondary">
                                        <span class="h-2 w-2 shrink-0 rounded-full {{ $zoneDotClass }}" aria-hidden="true"></span>
                                        {{ $zone->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap"><x-state-pill :state="$status" /></td>
                                <td class="whitespace-nowrap text-xs text-ink-muted">{{ $batch->status_changed_at?->diffForHumans() }}</td>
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
                <a href="{{ route('unit.orders') }}" wire:navigate class="link-draw inline-flex min-h-11 items-center text-sm font-medium text-brand">
                    Semua order
                </a>
            </div>

            <div class="divide-y divide-border-hairline/70">
                @forelse ($openOrders as $order)
                    <a href="{{ route('unit.orders.show', $order) }}" wire:navigate
                       class="block px-5 py-3.5 transition-[background-color,transform] duration-150 hover:bg-white/65 active:scale-[0.99]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-semibold text-ink-primary">{{ $order->order_number }}</span>
                            <x-state-pill :state="$order->status" />
                        </div>
                        <div class="stat-num mt-1 text-xs text-ink-muted">
                            {{ $order->sent_at->format('d/m H:i') }} · {{ $order->box_count }} box
                        </div>
                    </a>
                @empty
                    <div class="px-5 py-9 text-center">
                        <div class="text-sm font-medium text-ink-primary">Semua order sudah selesai</div>
                        <p class="mt-1 text-xs text-ink-secondary">Tidak ada pengiriman aktif yang sedang diproses CSSD.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
