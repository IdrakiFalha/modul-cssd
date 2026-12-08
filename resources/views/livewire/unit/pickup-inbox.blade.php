<div wire:poll.15s>
    <x-page-header title="Pengambilan &amp; Pemakaian Alat"
                   subtitle="Konfirmasi penerimaan alat steril dari CSSD dan tandai alat saat sedang dipakai di unit." />

    @if ($feedbackError)
        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $feedbackError }}
        </div>
    @endif

    <div class="space-y-6">
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    Menunggu Konfirmasi Terima ({{ $pendingPickups->count() }})
                </h2>
            </div>

            <div class="divide-y divide-slate-200">
                @forelse ($pendingPickups as $pickup)
                    <div wire:key="pending-{{ $pickup->id }}" class="flex flex-wrap items-start justify-between gap-4 p-5">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-semibold text-slate-900">{{ $pickup->pickup_number }}</span>
                                <x-state-pill :state="$pickup->status" />
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $pickup->delivery_method->label() }}
                                </span>
                            </div>

                            <p class="text-xs text-slate-500">
                                Disiapkan oleh {{ $pickup->dispatchedBy?->name ?? 'Petugas CSSD' }}
                                pada {{ $pickup->dispatched_at->format('d/m/Y H:i') }}
                                @if ($pickup->notes)
                                    &middot; {{ $pickup->notes }}
                                @endif
                            </p>

                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach ($pickup->batches as $batch)
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs hover:border-teal-300">
                                        <span class="font-mono font-semibold text-teal-700">{{ $batch->public_code }}</span>
                                        <span class="text-slate-700">{{ $batch->displayName() }} ({{ $batch->displayQuantity() }})</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <button type="button"
                                wire:click="openConfirm({{ $pickup->id }})"
                                class="btn-primary shrink-0">
                            Konfirmasi Terima
                        </button>
                    </div>
                @empty
                    <div class="p-6">
                        <x-empty-state title="Tidak ada pengiriman menunggu konfirmasi"
                                       description="Pengiriman alat steril yang siap diambil atau sedang diantar CSSD akan muncul di sini." />
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    Stok Steril di Unit ({{ $unitBatches->count() }})
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">Tandai &ldquo;Sedang Dipakai&rdquo; saat alat digunakan untuk tindakan.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode Label</th>
                            <th>Alat / Set</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Diperbarui</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unitBatches as $batch)
                            <tr wire:key="unit-batch-{{ $batch->id }}">
                                <td>
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                        {{ $batch->public_code }}
                                    </a>
                                </td>
                                <td class="font-medium text-slate-900">{{ $batch->displayName() }}</td>
                                <td>{{ $batch->displayQuantity() }}</td>
                                <td><x-state-pill :state="$batch->statusEnum()" /></td>
                                <td class="text-xs text-slate-500">{{ $batch->status_changed_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-right">
                                    @can('markInUse', $batch)
                                        <button type="button"
                                                wire:click="markInUse({{ $batch->id }})"
                                                class="btn-secondary">
                                            Tandai Sedang Dipakai
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">Sudah dipakai</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <x-empty-state colspan="6"
                                           title="Belum ada stok alat steril di unit"
                                           description="Konfirmasi penerimaan di atas terlebih dahulu." />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Riwayat Penerimaan Unit</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>No. Pickup</th>
                            <th>Metode</th>
                            <th>Batch</th>
                            <th>Diterima Oleh</th>
                            <th>Waktu Terima</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historyPickups as $pickup)
                            <tr wire:key="hist-{{ $pickup->id }}">
                                <td class="font-mono text-xs font-semibold text-slate-800">{{ $pickup->pickup_number }}</td>
                                <td>{{ $pickup->delivery_method->label() }}</td>
                                <td>{{ $pickup->batches_count }} batch</td>
                                <td>{{ $pickup->receiver_name ?: $pickup->confirmedBy?->name ?? '—' }}</td>
                                <td class="text-xs text-slate-500">{{ $pickup->confirmed_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <x-empty-state colspan="5" title="Belum ada riwayat penerimaan" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($historyPickups->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $historyPickups->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-modal :show="$showConfirmModal" title="Konfirmasi Penerimaan Alat Steril">
        <form wire:submit="confirmReceipt" class="space-y-4">
            <div>
                <label for="receiver-name" class="field-label">Nama Penerima di Unit</label>
                <input id="receiver-name" type="text" wire:model="receiverName" class="field-input">
                @error('receiverName') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Konfirmasi Terima</button>
            </div>
        </form>
    </x-modal>
</div>
