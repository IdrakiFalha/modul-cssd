<div>
    <x-page-header title="Distribusi Alat Steril"
                   subtitle="Pilih batch berstatus Steril — Tersimpan untuk diambil unit atau diantar CSSD." />

    @if ($feedbackError)
        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $feedbackError }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-56 flex-1">
                        <label for="dist-unit" class="field-label">Unit Tujuan</label>
                        <select id="dist-unit" wire:model.live="unitId" class="field-input">
                            <option value="">— Pilih Unit —</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">
                                    {{ $unit->name }} ({{ $unit->sterile_ready_count }} batch steril siap)
                                </option>
                            @endforeach
                        </select>
                        @error('unitId') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    @if ($readyBatches->isNotEmpty())
                        <div class="flex gap-2">
                            <button type="button" wire:click="selectAllForUnit" class="btn-secondary">Pilih Semua</button>
                            @if ($selectedBatchIds !== [])
                                <button type="button" wire:click="clearSelection" class="btn-secondary">Kosongkan</button>
                            @endif
                        </div>
                    @endif
                </div>

                @error('selectedBatchIds') <p class="field-error mt-2">{{ $message }}</p> @enderror

                <div class="mt-4 overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th class="w-10">Pilih</th>
                                <th>Kode Label</th>
                                <th>Alat / Set</th>
                                <th>Jumlah</th>
                                <th>Order Asal</th>
                                <th>Steril Sejak</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($readyBatches as $batch)
                                <tr wire:key="ready-{{ $batch->id }}">
                                    <td>
                                        <input type="checkbox"
                                               value="{{ $batch->id }}"
                                               wire:model.live="selectedBatchIds"
                                               class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                    </td>
                                    <td>
                                        <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                           class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                            {{ $batch->public_code }}
                                        </a>
                                    </td>
                                    <td class="font-medium text-slate-900">{{ $batch->displayName() }}</td>
                                    <td>{{ $batch->displayQuantity() }}</td>
                                    <td class="font-mono text-xs text-slate-500">
                                        {{ $batch->currentDeliveryOrder?->order_number ?? '—' }}
                                    </td>
                                    <td class="text-xs text-slate-500">
                                        {{ $batch->status_changed_at?->format('d/m H:i') }}
                                    </td>
                                </tr>
                            @empty
                                <x-empty-state colspan="6"
                                               title="Tidak ada batch steril siap distribusi"
                                               description="Pilih unit lain atau pastikan batch sudah dipindai di stasiun Penyimpanan Steril." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <form wire:submit="dispatchPickup" class="card space-y-4 p-5">
                <h2 class="text-sm font-semibold text-slate-900">Buat Dokumen Distribusi</h2>

                <div class="rounded-lg bg-slate-50 px-3.5 py-2.5 text-sm">
                    <span class="text-slate-500">Batch dipilih:</span>
                    <span class="font-semibold text-slate-900">{{ count($selectedBatchIds) }}</span>
                </div>

                <div>
                    <label for="delivery-method" class="field-label">Metode Distribusi</label>
                    <select id="delivery-method" wire:model="deliveryMethod" class="field-input">
                        @foreach ($deliveryMethods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('deliveryMethod') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="dist-notes" class="field-label">Catatan (opsional)</label>
                    <textarea id="dist-notes" wire:model="notes" rows="3"
                              placeholder="Mis. Diantar perawat piket / box sterilisasi #2"
                              class="field-input"></textarea>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit"
                        class="btn-primary w-full"
                        @disabled($selectedBatchIds === [])>
                    Kirim &amp; Beri Notifikasi Unit
                </button>
            </form>
        </div>
    </div>

    <div class="card mt-6">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Distribusi</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>No. Pickup</th>
                        <th>Unit</th>
                        <th>Metode</th>
                        <th>Jumlah Batch</th>
                        <th>Status</th>
                        <th>Dikirim Oleh</th>
                        <th>Diterima Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pickups as $pickup)
                        <tr wire:key="pickup-{{ $pickup->id }}">
                            <td class="font-mono text-xs font-semibold text-slate-800">{{ $pickup->pickup_number }}</td>
                            <td class="font-medium text-slate-900">{{ $pickup->unit->name }}</td>
                            <td>{{ $pickup->delivery_method->label() }}</td>
                            <td>{{ $pickup->batches_count }} batch</td>
                            <td><x-state-pill :state="$pickup->status" /></td>
                            <td class="text-xs text-slate-500">
                                {{ $pickup->dispatchedBy?->name ?? '—' }}<br>
                                {{ $pickup->dispatched_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-xs text-slate-500">
                                @if ($pickup->confirmed_at)
                                    {{ $pickup->receiver_name ?: $pickup->confirmedBy?->name }}<br>
                                    {{ $pickup->confirmed_at->format('d/m/Y H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <x-empty-state colspan="7" title="Belum ada dokumen distribusi" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pickups->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">
                {{ $pickups->links() }}
            </div>
        @endif
    </div>
</div>
