<div wire:poll.20s>
    <x-page-header title="Order Masuk" subtitle="Kiriman alat kotor dari seluruh unit rumah sakit" />

    @if ($pendingCount > 0)
        <div role="status" class="mb-5 flex items-center gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <span class="stat-num flex h-7 min-w-7 shrink-0 items-center justify-center rounded-md bg-amber-200 px-2 font-semibold text-amber-950">{{ $pendingCount }}</span>
            <span>order menunggu pendataan. Unit tidak dapat melihat rincian alat sebelum CSSD menyimpan pendataan.</span>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 border-b border-border-hairline p-4">
            <div class="w-full sm:max-w-xs">
                <label for="queue-search" class="sr-only">Cari nomor order atau nama pengantar</label>
                <input id="queue-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off" spellcheck="false"
                       placeholder="Cari nomor order atau pengantar…" class="field-input">
            </div>

            <div class="w-full sm:max-w-[14rem]">
                <label for="queue-status" class="sr-only">Filter status order</label>
                <select id="queue-status" wire:model.live="filterStatus" class="field-input">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:max-w-[14rem]">
                <label for="queue-unit" class="sr-only">Filter unit pengirim</label>
                <select id="queue-unit" wire:model.live="filterUnit" class="field-input">
                    <option value="">Semua unit</option>
                    @foreach ($unitOptions as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>

            <span wire:loading wire:target="search,filterStatus,filterUnit,resetFilters"
                  class="text-xs text-ink-muted" role="status">Memuat antrean order…</span>
        </div>

        <div wire:loading wire:target="search,filterStatus,filterUnit,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="5" :cols="8" />
        </div>

        <div class="overflow-x-auto"
             wire:loading.remove wire:target="search,filterStatus,filterUnit,resetFilters,gotoPage,previousPage,nextPage">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor order</th>
                        <th>Unit pengirim</th>
                        <th>Dikirim</th>
                        <th>Pengantar</th>
                        <th>Box</th>
                        <th>Label</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php($needsIntake = $order->status === \App\Enums\DeliveryOrderStatus::PendingCssdIntake)
                        <tr wire:key="order-{{ $order->id }}" @class(['bg-amber-50/50' => $needsIntake])>
                            <td class="whitespace-nowrap font-mono text-xs font-semibold text-ink-primary" translate="no">{{ $order->order_number }}</td>
                            <td class="font-medium text-ink-primary">{{ $order->originUnit->name }}</td>
                            <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $order->sent_at->format('d/m H:i') }}</td>
                            <td>{{ $order->courier_name }}</td>
                            <td>{{ $order->box_count }}</td>
                            <td>{{ $order->item_batches_count ?: '-' }}</td>
                            <td><x-state-pill :state="$order->status" /></td>
                            <td class="text-right">
                                <a href="{{ route('cssd.orders.show', $order->id) }}" wire:navigate
                                   class="{{ $needsIntake ? 'btn-primary' : 'btn-secondary' }}">
                                    {{ $needsIntake ? 'Data Isi' : 'Detail Order' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '' || $filterStatus !== '' || $filterUnit !== '')
                            <x-empty-state colspan="8"
                                           title="Order tidak ditemukan"
                                           description="Tidak ada order yang cocok dengan filter aktif saat ini.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Filter</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="8"
                                           title="Belum ada order masuk"
                                           description="Order akan muncul di sini begitu unit mengirim alat kotor." />
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="border-t border-border-hairline p-4">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
