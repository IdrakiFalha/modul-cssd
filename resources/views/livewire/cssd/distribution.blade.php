<div>
    <x-page-header title="Distribusi Alat Steril"
                   subtitle="Pilih batch berstatus Tersimpan Steril untuk diambil unit atau diantar CSSD" />

    @if ($feedbackError)
        <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $feedbackError }}
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card overflow-hidden">
                <div class="border-b border-border-hairline p-5">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="w-full sm:min-w-56 sm:flex-1">
                            <label for="dist-unit" class="field-label">Unit Tujuan</label>
                            <select id="dist-unit" wire:model.live="unitId" class="field-input">
                                <option value="">Pilih unit tujuan</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">
                                        {{ $unit->name }} ({{ $unit->sterile_ready_count }} batch steril siap)
                                    </option>
                                @endforeach
                            </select>
                            @error('unitId') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>

                        @if ($readyBatches->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                <button type="button" wire:click="selectAllForUnit" class="btn-secondary">Pilih Semua</button>
                                @if ($selectedBatchIds !== [])
                                    <button type="button" wire:click="clearSelection" class="btn-secondary">Kosongkan</button>
                                @endif
                            </div>
                        @endif
                    </div>

                    @error('selectedBatchIds') <p class="field-error mt-2" role="alert">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="unitId" class="mt-2 text-xs text-ink-muted" role="status">Memuat daftar batch steril...</div>
                </div>

                <div wire:loading wire:target="unitId">
                    <x-table-skeleton :rows="4" :cols="6" />
                </div>

                <div class="overflow-x-auto" wire:loading.remove wire:target="unitId">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th class="w-12">Pilih</th>
                                <th>Kode label</th>
                                <th>Alat / set</th>
                                <th>Jumlah</th>
                                <th>Order asal</th>
                                <th>Steril sejak</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($readyBatches as $batch)
                                <tr wire:key="ready-{{ $batch->id }}">
                                    <td>
                                        <label class="inline-flex min-h-11 min-w-11 items-center justify-center">
                                            <input type="checkbox"
                                                   value="{{ $batch->id }}"
                                                   wire:model.live="selectedBatchIds"
                                                   aria-label="Pilih batch {{ $batch->public_code }}"
                                                   class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                                        </label>
                                    </td>
                                    <td>
                                        <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                           class="font-mono text-xs font-semibold text-brand hover:underline">
                                            {{ $batch->public_code }}
                                        </a>
                                    </td>
                                    <td class="font-medium text-ink-primary">{{ $batch->displayName() }}</td>
                                    <td>{{ $batch->displayQuantity() }}</td>
                                    <td class="font-mono text-xs text-ink-muted">
                                        {{ $batch->currentDeliveryOrder?->order_number ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap font-mono text-xs text-ink-muted">
                                        {{ $batch->status_changed_at?->format('d/m H:i') }}
                                    </td>
                                </tr>
                            @empty
                                <x-empty-state colspan="6"
                                               title="Tidak ada batch steril siap distribusi"
                                               description="Pilih unit lain atau pastikan batch sudah dipindai di stasiun Lolos Cek Steril (Gudang)." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <form wire:submit="dispatchPickup" class="card space-y-4 p-5">
                <h2 class="text-base font-semibold text-ink-primary">Buat dokumen distribusi</h2>

                <div class="flex items-center justify-between rounded-lg border border-border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm">
                    <span class="text-ink-secondary">Batch dipilih</span>
                    <span class="stat-num font-semibold text-ink-primary">{{ count($selectedBatchIds) }}</span>
                </div>

                <div>
                    <label for="delivery-method" class="field-label">Metode Distribusi</label>
                    <select id="delivery-method" wire:model="deliveryMethod" class="field-input">
                        @foreach ($deliveryMethods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('deliveryMethod') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="dist-notes" class="field-label">Catatan (opsional)</label>
                    <textarea id="dist-notes" wire:model="notes" rows="3"
                              placeholder="Contoh: Diantar perawat piket atau box sterilisasi #2"
                              class="field-input"></textarea>
                    @error('notes') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <button type="submit"
                        class="btn-primary w-full"
                        wire:loading.attr="disabled"
                        wire:target="dispatchPickup"
                        @disabled($selectedBatchIds === [])>
                    <span wire:loading.remove wire:target="dispatchPickup">Kirim &amp; Beri Notifikasi Unit</span>
                    <span wire:loading wire:target="dispatchPickup">Membuat dokumen...</span>
                </button>
            </form>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-border-hairline px-5 py-4">
            <h2 class="text-base font-semibold text-ink-primary">Riwayat distribusi</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>No. pickup</th>
                        <th>Unit</th>
                        <th>Metode</th>
                        <th>Jumlah batch</th>
                        <th>Status</th>
                        <th>Dikirim oleh</th>
                        <th>Diterima oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pickups as $pickup)
                        <tr wire:key="pickup-{{ $pickup->id }}">
                            <td class="font-mono text-xs font-semibold text-ink-primary">{{ $pickup->pickup_number }}</td>
                            <td class="font-medium text-ink-primary">{{ $pickup->unit->name }}</td>
                            <td>{{ $pickup->delivery_method->label() }}</td>
                            <td>{{ $pickup->batches_count }} batch</td>
                            <td><x-state-pill :state="$pickup->status" /></td>
                            <td class="text-xs text-ink-secondary">
                                {{ $pickup->dispatchedBy?->name ?? '-' }}<br>
                                <span class="font-mono text-ink-muted">{{ $pickup->dispatched_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="text-xs text-ink-secondary">
                                @if ($pickup->confirmed_at)
                                    {{ $pickup->receiver_name ?: $pickup->confirmedBy?->name }}<br>
                                    <span class="font-mono text-ink-muted">{{ $pickup->confirmed_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="text-ink-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-state colspan="7"
                                       title="Belum ada dokumen distribusi"
                                       description="Dokumen pengambilan atau pengantaran alat steril akan tercatat di sini." />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pickups->hasPages())
            <div class="border-t border-border-hairline px-5 py-3">
                {{ $pickups->links() }}
            </div>
        @endif
    </div>
</div>
