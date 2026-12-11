<div wire:poll.20s>
    <x-page-header title="Order Saya"
                   :subtitle="'Riwayat pengiriman alat dari ' . (auth()->user()->unit?->name ?? 'Unit') . ' ke CSSD'">
        <x-slot:actions>
            <a href="{{ route('unit.orders.create') }}" wire:navigate class="btn-primary">Buat Order</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 border-b border-border-hairline p-4">
            <div class="w-full sm:max-w-xs">
                <label for="unit-order-search" class="sr-only">Cari nomor order atau nama pengantar</label>
                <input id="unit-order-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off" spellcheck="false"
                       placeholder="Cari nomor order atau pengantar…" class="field-input">
            </div>

            <div class="w-full sm:max-w-xs">
                <label for="unit-order-status" class="sr-only">Filter status order</label>
                <select id="unit-order-status" wire:model.live="filterStatus" class="field-input">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <span wire:loading wire:target="search,filterStatus,resetFilters"
                  class="text-xs text-ink-muted" role="status">Memuat daftar order…</span>
        </div>

        <div wire:loading wire:target="search,filterStatus,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="5" :cols="6" />
        </div>

        <div class="overflow-x-auto"
             wire:loading.remove wire:target="search,filterStatus,resetFilters,gotoPage,previousPage,nextPage">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nomor order</th>
                        <th>Dikirim</th>
                        <th>Petugas pengantar</th>
                        <th>Box</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td class="whitespace-nowrap font-mono text-xs font-semibold text-ink-primary" translate="no">{{ $order->order_number }}</td>
                            <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $order->sent_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $order->courier_name }}</td>
                            <td>{{ $order->box_count }}</td>
                            <td><x-state-pill :state="$order->status" /></td>
                            <td class="text-right">
                                <a href="{{ route('unit.orders.show', $order->id) }}" wire:navigate class="btn-secondary">
                                    Detail Order
                                </a>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '' || $filterStatus !== '')
                            <x-empty-state colspan="6"
                                           title="Order tidak ditemukan"
                                           description="Tidak ada order yang cocok dengan kata kunci atau status yang dipilih.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Filter</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="6"
                                           title="Belum ada order pengiriman"
                                           description="Kirim alat kotor ke CSSD dengan membuat order baru.">
                                <x-slot:actions>
                                    <a href="{{ route('unit.orders.create') }}" wire:navigate class="btn-primary">Buat Order</a>
                                </x-slot:actions>
                            </x-empty-state>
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
