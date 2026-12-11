<div wire:poll.15s>
    <x-page-header title="Pengambilan & Pemakaian Alat"
                   subtitle="Konfirmasi penerimaan alat steril dari CSSD dan tandai alat saat sedang dipakai di unit" />

    @if ($feedbackError)
        <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $feedbackError }}
        </div>
    @endif

    <div class="space-y-6">
        <div class="card overflow-hidden">
            <div class="border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">
                    Menunggu konfirmasi terima ({{ $pendingPickups->count() }})
                </h2>
            </div>

            <div class="divide-y divide-border-hairline">
                @forelse ($pendingPickups as $pickup)
                    <div wire:key="pending-{{ $pickup->id }}" class="flex flex-wrap items-start justify-between gap-4 p-5">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-semibold text-ink-primary">{{ $pickup->pickup_number }}</span>
                                <x-state-pill :state="$pickup->status" />
                                <span class="rounded-md bg-surface-subtle px-2 py-0.5 text-xs font-medium text-ink-secondary ring-1 ring-inset ring-border-hairline">
                                    {{ $pickup->delivery_method->label() }}
                                </span>
                            </div>

                            <p class="stat-num text-xs text-ink-muted">
                                Disiapkan oleh {{ $pickup->dispatchedBy?->name ?? 'Petugas CSSD' }}
                                pada {{ $pickup->dispatched_at->format('d/m/Y H:i') }}
                                @if ($pickup->notes)
                                    · {{ $pickup->notes }}
                                @endif
                            </p>

                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach ($pickup->batches as $batch)
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                       class="card-interactive inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-border-hairline bg-[#f6fbff] px-3 py-1.5 text-xs hover:bg-white">
                                        <span class="font-mono font-semibold text-brand">{{ $batch->public_code }}</span>
                                        <span class="text-ink-primary">{{ $batch->displayName() }} ({{ $batch->displayQuantity() }})</span>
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
                    <div class="px-5 py-9 text-center">
                        <div class="text-sm font-medium text-ink-primary">Tidak ada pengiriman menunggu konfirmasi</div>
                        <p class="mx-auto mt-1 max-w-md text-sm text-ink-secondary">
                            Pengiriman alat steril yang siap diambil atau sedang diantar CSSD akan muncul di sini.
                        </p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card p-5">
            <h2 class="text-base font-semibold text-ink-primary">Tandai alat sedang dipakai (scan atau ketik kode QR)</h2>
            <p class="mt-0.5 text-xs text-ink-secondary">
                Pindai label QR pada kemasan alat yang sudah diterima unit saat mulai digunakan untuk tindakan.
            </p>

            <form wire:submit="markInUseByCode" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="in-use-code" class="field-label">Kode label alat</label>
                    <input id="in-use-code" type="text" wire:model="inUseCode"
                           autocomplete="off" autocapitalize="characters" spellcheck="false"
                           placeholder="CSSD-XXXXXXXX"
                           class="field-input font-mono uppercase tracking-wider">
                </div>
                <button type="submit" class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="markInUseByCode">
                    <span wire:loading.remove wire:target="markInUseByCode">Tandai Dipakai</span>
                    <span wire:loading wire:target="markInUseByCode">Memproses...</span>
                </button>
            </form>

            @if ($inUseFeedback)
                @php
                    $isOk = $inUseFeedback['type'] === 'success';
                @endphp
                <div role="{{ $isOk ? 'status' : 'alert' }}"
                     aria-live="polite"
                     @class([
                         'mt-3 rounded-lg border px-4 py-2.5 text-sm',
                         'feedback-pop border-emerald-300 bg-emerald-50 text-emerald-950' => $isOk,
                         'feedback-shake border-red-300 bg-red-50 text-red-800' => ! $isOk,
                     ])>
                    {{ $inUseFeedback['message'] }}
                </div>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">
                    Stok steril di unit ({{ $unitBatches->count() }})
                </h2>
                <p class="mt-0.5 text-xs text-ink-muted">Atau klik langsung tombol di daftar berikut saat alat mulai digunakan.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Kode label</th>
                            <th>Alat / set</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Diperbarui</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unitBatches as $batch)
                            <tr wire:key="unit-batch-{{ $batch->id }}">
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-brand hover:underline">
                                        {{ $batch->public_code }}
                                    </a>
                                </td>
                                <td class="font-medium text-ink-primary">{{ $batch->displayName() }}</td>
                                <td>{{ $batch->displayQuantity() }}</td>
                                <td><x-state-pill :state="$batch->statusEnum()" /></td>
                                <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $batch->status_changed_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-right">
                                    @can('markInUse', $batch)
                                        <button type="button"
                                                wire:click="markInUse({{ $batch->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="markInUse({{ $batch->id }})"
                                                class="btn-secondary">
                                            <span wire:loading.remove wire:target="markInUse({{ $batch->id }})">Tandai Sedang Dipakai</span>
                                            <span wire:loading wire:target="markInUse({{ $batch->id }})">Memproses...</span>
                                        </button>
                                    @else
                                        <span class="text-xs text-ink-muted">Sudah dipakai</span>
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

        <div class="card overflow-hidden">
            <div class="border-b border-border-hairline px-5 py-4">
                <h2 class="text-base font-semibold text-ink-primary">Riwayat penerimaan unit</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>No. pickup</th>
                            <th>Metode</th>
                            <th>Batch</th>
                            <th>Diterima oleh</th>
                            <th>Waktu terima</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historyPickups as $pickup)
                            <tr wire:key="hist-{{ $pickup->id }}">
                                <td class="whitespace-nowrap font-mono text-xs font-semibold text-ink-primary">{{ $pickup->pickup_number }}</td>
                                <td>{{ $pickup->delivery_method->label() }}</td>
                                <td>{{ $pickup->batches_count }} batch</td>
                                <td>{{ $pickup->receiver_name ?: ($pickup->confirmedBy?->name ?? '-') }}</td>
                                <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $pickup->confirmed_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <x-empty-state colspan="5"
                                           title="Belum ada riwayat penerimaan"
                                           description="Daftar distribusi yang sudah Anda konfirmasi akan tersimpan di sini." />
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($historyPickups->hasPages())
                <div class="border-t border-border-hairline px-5 py-3">
                    {{ $historyPickups->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-modal :show="$showConfirmModal" title="Konfirmasi Penerimaan Alat Steril">
        <form wire:submit="confirmReceipt" id="confirm-receipt-form" class="space-y-4">
            <div>
                <label for="receiver-name" class="field-label">Nama Penerima di Unit</label>
                <input id="receiver-name" type="text" wire:model="receiverName" class="field-input">
                @error('receiverName') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
            <button type="submit" form="confirm-receipt-form" class="btn-primary" wire:loading.attr="disabled" wire:target="confirmReceipt">
                <span wire:loading.remove wire:target="confirmReceipt">Konfirmasi Terima</span>
                <span wire:loading wire:target="confirmReceipt">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
