<div>
    <x-page-header :title="'Batch ' . $batch->public_code"
                   :subtitle="$batch->displayName() . ' · ' . $batch->displayQuantity() . ' · ' . $batch->originUnit->name">
        <x-slot:actions>
            <x-state-pill :state="$status->zone()" />
            <x-state-pill :state="$status" />
            @if (auth()->user()?->isAdmin() || auth()->user()?->isCssdStaff())
                <a href="{{ route('cssd.labels', ['q' => $batch->public_code]) }}" wire:navigate class="btn-secondary">
                    Cetak Label
                </a>
            @endif
            @can('override', $batch)
                <button type="button" wire:click="openOverride" class="btn-secondary">
                    Koreksi Admin
                </button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5">
        <x-cssd-flow-strip :active-stage="$status->flowStage()" />
    </div>

    @if ($feedbackError)
        <div role="alert" class="mb-5 rounded-xl border border-red-300 bg-red-50 px-5 py-3.5 text-sm text-red-800">
            {{ $feedbackError }}
        </div>
    @endif

    @if ($batch->supersessionsAsOld->isNotEmpty())
        @php
            $sup = $batch->supersessionsAsOld->first();
        @endphp
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950" role="status">
            <div class="font-semibold">Barcode ini telah diganti ({{ $sup->reason ?: 'Tanpa keterangan' }})</div>
            @if ($sup->newBatch)
                <p class="mt-1">
                    Lacak barcode penggantinya:
                    <a href="{{ route('batches.show', $sup->newBatch) }}" wire:navigate
                       class="font-mono font-semibold text-brand-ink underline">
                        {{ $sup->newBatch->public_code }}
                    </a>
                </p>
            @endif
        </div>
    @endif

    @if (! empty($availableTransitions))
        <div class="card mb-5 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-ink-primary">Aksi tahap &amp; cek kualitas CSSD</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Pindahkan status batch sesuai hasil pemeriksaan (termasuk kemas ulang atau cuci ulang bila indikator gagal).
                    </p>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($availableTransitions as $target)
                    @php
                        $isLoopback = ($status === \App\Enums\ItemBatchStatus::CleanlinessCheckPending && $target === \App\Enums\ItemBatchStatus::Washing)
                            || ($status === \App\Enums\ItemBatchStatus::SterileCheckPending && in_array($target, [\App\Enums\ItemBatchStatus::Packing, \App\Enums\ItemBatchStatus::Washing], true));
                        $buttonLabel = match (true) {
                            $status === \App\Enums\ItemBatchStatus::CleanlinessCheckPending && $target === \App\Enums\ItemBatchStatus::Washing => 'Gagal Cek: Cuci Ulang',
                            $status === \App\Enums\ItemBatchStatus::CleanlinessCheckPending && $target === \App\Enums\ItemBatchStatus::CleanPendingPack => 'Lolos Cek Kebersihan (Siap Kemas)',
                            $status === \App\Enums\ItemBatchStatus::SterileCheckPending && $target === \App\Enums\ItemBatchStatus::Packing => 'Gagal Steril: Kemas Ulang',
                            $status === \App\Enums\ItemBatchStatus::SterileCheckPending && $target === \App\Enums\ItemBatchStatus::Washing => 'Gagal Steril: Cuci Ulang',
                            $status === \App\Enums\ItemBatchStatus::SterileCheckPending && $target === \App\Enums\ItemBatchStatus::SterileStored => 'Lolos Cek Steril (Masuk Gudang)',
                            default => 'Pindahkan ke ' . $target->label(),
                        };
                    @endphp
                    <button type="button"
                            wire:key="move-{{ $target->value }}"
                            wire:click="moveTo('{{ $target->value }}')"
                            wire:loading.attr="disabled"
                            wire:target="moveTo('{{ $target->value }}')"
                            @if ($isLoopback)
                                wire:confirm="Kembalikan batch {{ $batch->public_code }} ke tahap {{ $target->label() }}?"
                            @endif
                            class="{{ $isLoopback ? 'btn-danger' : 'btn-primary' }}">
                        <span wire:loading.remove wire:target="moveTo('{{ $target->value }}')">{{ $buttonLabel }}</span>
                        <span wire:loading wire:target="moveTo('{{ $target->value }}')">Memproses...</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card overflow-hidden">
                <div class="border-b border-border-hairline px-5 py-4">
                    <h2 class="text-base font-semibold text-ink-primary">Jejak audit &amp; perpindahan status</h2>
                </div>

                <div class="divide-y divide-border-hairline/70">
                    @forelse ($events as $event)
                        <div wire:key="ev-{{ $event->id }}" class="flex flex-wrap items-start justify-between gap-4 px-5 py-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-sm">
                                    @if ($event->from_status)
                                        <span class="text-ink-muted">{{ $event->from_status->label() }}</span>
                                        <span class="text-ink-muted" aria-hidden="true">/</span>
                                    @endif
                                    <x-state-pill :state="$event->to_status" />
                                    @if ($event->is_admin_override)
                                        <span class="rounded-md bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800 ring-1 ring-inset ring-red-300">
                                            Override Admin
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-ink-secondary">
                                    Oleh <span class="font-medium text-ink-primary">{{ $event->actorName() }}</span>
                                    @if ($event->stationLabel())
                                        · {{ $event->stationLabel() }}
                                    @endif
                                    · Input: {{ $event->input_method->label() }}
                                </div>
                                @if ($event->note)
                                    <p class="text-xs text-ink-muted">Catatan: {{ $event->note }}</p>
                                @endif
                            </div>

                            <div class="stat-num shrink-0 text-right text-xs text-ink-muted">
                                <div>{{ $event->occurred_at?->format('d/m/Y') }}</div>
                                <div class="font-mono">{{ $event->occurred_at?->format('H:i:s') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center">
                            <div class="text-sm font-medium text-ink-primary">Belum ada jejak scan tercatat</div>
                            <p class="mx-auto mt-1 max-w-md text-sm text-ink-secondary">
                                Batch ini baru didata masuk CSSD dan belum dipindai di stasiun.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

            @if ($lineage->count() > 1)
                <div class="card p-5">
                    <h2 class="text-sm font-semibold text-ink-primary">Rantai penggantian barcode</h2>
                    <p class="mt-0.5 text-xs text-ink-secondary">
                        Urutan label lama hingga label aktif untuk menelusuri riwayat alat fisik yang sama.
                    </p>
                    <ol class="mt-3 flex flex-wrap items-center gap-2">
                        @foreach ($lineage as $node)
                            @php
                                $isCurrent = $node->id === $batch->id;
                            @endphp
                            <li wire:key="lin-{{ $node->id }}" class="flex items-center gap-2">
                                <a href="{{ route('batches.show', $node) }}" wire:navigate
                                   @class([
                                       'card-interactive inline-flex min-h-11 items-center rounded-lg border px-3 py-1.5 font-mono text-xs font-semibold',
                                       'border-brand bg-brand-tint text-brand-ink' => $isCurrent,
                                       'border-border-control bg-[#f6fbff] text-ink-primary hover:bg-white hover:text-brand' => ! $isCurrent,
                                   ])>
                                    {{ $node->public_code }}
                                </a>
                                @if (! $loop->last)
                                    <span class="text-xs text-ink-muted" aria-hidden="true">→</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @elseif ($batch->supersessionsAsNew->isNotEmpty())
                <div class="card p-5">
                    <h2 class="text-sm font-semibold text-ink-primary">Berasal dari barcode sebelumnya</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($batch->supersessionsAsNew as $oldSup)
                            @if ($oldSup->oldBatch)
                                <a href="{{ route('batches.show', $oldSup->oldBatch) }}" wire:navigate
                                   class="inline-flex min-h-11 items-center rounded-lg border border-border-control bg-surface-subtle px-3 py-1.5 font-mono text-xs font-semibold text-ink-primary transition-colors duration-150 hover:border-brand hover:text-brand">
                                    {{ $oldSup->oldBatch->public_code }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($batch->instrumentSet && $batch->instrumentSet->items->isNotEmpty())
                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Komposisi set: {{ $batch->instrumentSet->name }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama alat</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batch->instrumentSet->items as $setItem)
                                    <tr>
                                        <td class="font-mono text-xs text-ink-muted">{{ $setItem->code }}</td>
                                        <td class="font-medium text-ink-primary">{{ $setItem->name }}</td>
                                        <td>{{ $setItem->pivot->quantity }} pcs</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="card flex flex-col items-center p-5 text-center">
                <x-brand-logo variant="footer" />
                <img src="{{ $qrDataUri }}" alt="Kode QR batch {{ $batch->public_code }}" width="128" height="128" class="mt-3 h-32 w-32">
                <div class="mt-3 font-mono text-base font-semibold text-ink-primary">{{ $batch->public_code }}</div>
                <div class="text-xs text-ink-muted">{{ $batch->batch_type->label() }}</div>
            </div>

            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-ink-primary">Informasi batch</h2>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Unit asal</dt>
                        <dd class="text-right font-medium text-ink-primary">{{ $batch->originUnit->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Jumlah</dt>
                        <dd class="stat-num text-right font-medium text-ink-primary">{{ $batch->displayQuantity() }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Order asal</dt>
                        <dd class="text-right font-mono text-xs font-medium text-ink-primary">
                            {{ $batch->currentDeliveryOrder?->order_number ?? '-' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Terakhir berubah</dt>
                        <dd class="stat-num text-right font-mono text-xs text-ink-secondary">
                            {{ $batch->status_changed_at?->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($batch->pickups->isNotEmpty())
                <div class="card p-5">
                    <h2 class="mb-3 text-sm font-semibold text-ink-primary">Riwayat distribusi</h2>
                    <div class="space-y-3">
                        @foreach ($batch->pickups as $pickup)
                            <div class="rounded-lg border border-border-hairline bg-surface-subtle/50 p-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-semibold text-ink-primary">{{ $pickup->pickup_number }}</span>
                                    <x-state-pill :state="$pickup->status" />
                                </div>
                                <div class="stat-num mt-1 text-ink-secondary">
                                    {{ $pickup->delivery_method->label() }} · {{ $pickup->dispatched_at->format('d/m H:i') }}
                                </div>
                                @if ($pickup->confirmed_at)
                                    <div class="stat-num mt-0.5 text-emerald-900">
                                        Diterima {{ $pickup->receiver_name ?: $pickup->confirmedBy?->name }} ({{ $pickup->confirmed_at->format('d/m H:i') }})
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-modal :show="$showOverrideModal" :title="'Koreksi Status Manual: ' . $batch->public_code">
        <form wire:submit="applyOverride" id="batch-override-form" class="space-y-4">
            <div class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-950">
                Override melewati aturan stasiun biasa dan dicatat permanen sebagai jejak audit Admin.
            </div>

            <div>
                <label for="batch-override-target" class="field-label">Status Tujuan</label>
                <select id="batch-override-target" wire:model="targetStatus" class="field-input">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('targetStatus') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="batch-override-reason" class="field-label">Alasan Koreksi (wajib)</label>
                <textarea id="batch-override-reason" wire:model="overrideReason" rows="3"
                          placeholder="Contoh: Salah scan stasiun saat shift malam, status dikembalikan setelah verifikasi fisik."
                          class="field-input"></textarea>
                @error('overrideReason') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
            <button type="submit" form="batch-override-form" class="btn-danger" wire:loading.attr="disabled" wire:target="applyOverride">
                <span wire:loading.remove wire:target="applyOverride">Simpan Override</span>
                <span wire:loading wire:target="applyOverride">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
