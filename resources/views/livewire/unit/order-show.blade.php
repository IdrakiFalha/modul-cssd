<div wire:poll.15s>
    <x-page-header :title="'Order ' . $order->order_number"
                   :subtitle="$order->originUnit->name . ' · dikirim ' . $order->sent_at->format('d/m/Y H:i')">
        <x-slot:actions>
            <a href="{{ route('unit.orders') }}" wire:navigate class="btn-secondary">Kembali</a>
            @can('cancel', $order)
                <button type="button" wire:click="$set('showCancel', true)" class="btn-danger">Batalkan Order</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            {{-- Rincian isi kiriman baru tampil setelah petugas CSSD menyelesaikan pendataan fisik. --}}
            @unless ($order->detailVisibleToUnit())
                <div class="card border-amber-300 bg-amber-50 p-6" role="status">
                    <div class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-900" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                        </svg>
                        <div>
                            <h2 class="text-sm font-semibold text-amber-950">{{ $order->statusLabel() }}</h2>
                            <p class="mt-1 text-sm text-amber-900">
                                @if ($order->status === \App\Enums\DeliveryOrderStatus::Cancelled)
                                    Order ini telah dibatalkan.
                                @else
                                    Petugas CSSD belum selesai menghitung dan mendata isi kiriman.
                                    Status akan terbarui otomatis di halaman ini setelah pendataan disimpan.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Rincian pendataan CSSD</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            Didata oleh {{ $order->intakeRecordedBy?->name ?? 'Petugas CSSD' }}
                            @if ($order->intake_recorded_at)
                                pada {{ $order->intake_recorded_at->format('d/m/Y H:i') }}
                            @endif
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Jenis</th>
                                    <th>Nama alat / set</th>
                                    <th>Jumlah</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recordedLines as $line)
                                    <tr>
                                        <td>{{ $line->line_type->label() }}</td>
                                        <td>
                                            <div class="font-medium text-ink-primary">{{ $line->subjectName() }}</div>
                                            <div class="font-mono text-xs text-ink-muted">{{ $line->subjectCode() }}</div>
                                        </td>
                                        <td>{{ $line->quantity }}</td>
                                        <td class="text-ink-secondary">{{ $line->notes ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Label QR yang dibuat ({{ $batches->count() }})</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Kode label</th>
                                    <th>Alat / set</th>
                                    <th>Jumlah</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batches as $batch)
                                    <tr wire:key="b-{{ $batch->id }}">
                                        <td>
                                            <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                               class="font-mono text-xs font-semibold text-brand hover:underline">
                                                {{ $batch->public_code }}
                                            </a>
                                        </td>
                                        <td class="font-medium text-ink-primary">{{ $batch->displayName() }}</td>
                                        <td>{{ $batch->displayQuantity() }}</td>
                                        <td><x-state-pill :state="$batch->statusEnum()" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endunless
        </div>

        <div class="space-y-5">
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-ink-primary">Informasi pengiriman</h2>
                <dl class="space-y-2.5 text-sm">
                    @foreach ([
                        'Status' => null,
                        'Unit pengirim' => $order->originUnit->name,
                        'Petugas pengantar' => $order->courier_name,
                        'Dibuat oleh' => $order->submittedBy->name,
                        'Jam kirim' => $order->sent_at->format('d/m/Y H:i'),
                        'Jumlah box' => $order->box_count . ' box',
                    ] as $label => $value)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-secondary">{{ $label }}</dt>
                            <dd class="stat-num text-right font-medium text-ink-primary">
                                @if ($label === 'Status')
                                    <x-state-pill :state="$order->status" />
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>

                @if ($order->notes)
                    <div class="mt-4 rounded-lg border border-border-hairline bg-surface-subtle p-3 text-sm text-ink-secondary">
                        <span class="font-medium text-ink-primary">Catatan:</span> {{ $order->notes }}
                    </div>
                @endif
            </div>

            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-ink-primary">Riwayat order</h2>
                <ol class="space-y-3">
                    @foreach ($order->events as $event)
                        <li class="flex gap-3 text-sm">
                            <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-brand" aria-hidden="true"></span>
                            <div>
                                <div class="font-medium text-ink-primary">{{ $event->to_status->label() }}</div>
                                <div class="stat-num text-xs text-ink-muted">
                                    {{ $event->occurred_at->format('d/m/Y H:i') }} · {{ $event->actorName() }}
                                </div>
                                @if ($event->note)
                                    <div class="mt-0.5 text-xs text-ink-secondary">{{ $event->note }}</div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>

    <x-modal :show="$showCancel" title="Batalkan Order">
        <form wire:submit="cancel" id="cancel-form" class="space-y-3">
            <p class="text-sm text-ink-secondary">
                Order hanya bisa dibatalkan selama CSSD belum mendata isinya.
                Pembatalan tercatat permanen beserta nama Anda dan alasannya.
            </p>
            <div>
                <label class="field-label" for="cancel-reason">Alasan Pembatalan</label>
                <textarea wire:model="cancelReason" id="cancel-reason" rows="3" class="field-input"
                          placeholder="Contoh: salah kirim unit, barang ditarik kembali"></textarea>
                @error('cancelReason') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="$dispatch('close-modal')" class="btn-secondary">Tutup</button>
            <button type="submit" form="cancel-form" class="btn-danger" wire:loading.attr="disabled" wire:target="cancel">
                <span wire:loading.remove wire:target="cancel">Batalkan Order</span>
                <span wire:loading wire:target="cancel">Membatalkan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
