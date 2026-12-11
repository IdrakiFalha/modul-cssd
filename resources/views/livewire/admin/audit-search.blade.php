<div>
    <x-page-header title="Audit & Koreksi Status Batch"
                   subtitle="Telusuri posisi seluruh batch alat medis atau lakukan override status dengan alasan wajib" />

    <div class="card overflow-hidden">
        <div class="border-b border-border-hairline p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="audit-q" class="field-label">Cari Kode / Alat / Order</label>
                    <input id="audit-q" type="search" wire:model.live.debounce.300ms="search"
                           autocomplete="off" spellcheck="false"
                           placeholder="Kode CSSD, nomor DO, atau nama alat…"
                           class="field-input">
                </div>

                <div>
                    <label for="audit-unit" class="field-label">Unit Asal</label>
                    <select id="audit-unit" wire:model.live="filterUnitId" class="field-input">
                        <option value="">Semua unit</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="audit-status" class="field-label">Status Batch</label>
                    <select id="audit-status" wire:model.live="filterStatus" class="field-input">
                        <option value="">Semua status</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink-primary">
                        <input type="checkbox" wire:model.live="onlyOverrides"
                               class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                        <span>Hanya yang pernah di-override</span>
                    </label>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-between gap-2">
                @if ($search !== '' || $filterUnitId !== '' || $filterStatus !== '' || $onlyOverrides)
                    <button type="button" wire:click="resetFilters" class="text-xs font-medium text-brand hover:underline">
                        Reset semua filter
                    </button>
                @else
                    <span></span>
                @endif
                <span wire:loading wire:target="search,filterUnitId,filterStatus,onlyOverrides,resetFilters"
                      class="text-xs text-ink-muted" role="status">Memuat hasil audit…</span>
            </div>
        </div>

        <div wire:loading wire:target="search,filterUnitId,filterStatus,onlyOverrides,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="6" :cols="7" />
        </div>

        <div class="overflow-x-auto"
             wire:loading.remove wire:target="search,filterUnitId,filterStatus,onlyOverrides,resetFilters,gotoPage,previousPage,nextPage">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kode batch</th>
                        <th>Alat / set</th>
                        <th>Unit asal</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Diperbarui</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        @php($status = $batch->statusEnum())
                        <tr wire:key="audit-{{ $batch->id }}">
                            <td class="whitespace-nowrap">
                                <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                   translate="no"
                                   class="font-mono text-xs font-semibold text-brand hover:underline">
                                    {{ $batch->public_code }}
                                </a>
                            </td>
                            <td class="font-medium text-ink-primary">
                                {{ $batch->displayName() }}
                                <span class="whitespace-nowrap text-xs font-normal text-ink-muted">({{ $batch->displayQuantity() }})</span>
                            </td>
                            <td>{{ $batch->originUnit->name }}</td>
                            <td class="whitespace-nowrap font-mono text-xs text-ink-muted">
                                {{ $batch->currentDeliveryOrder?->order_number ?? '-' }}
                            </td>
                            <td><x-state-pill :state="$status" /></td>
                            <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $batch->status_changed_at?->format('d/m/Y H:i') }}</td>
                            <td class="text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('batches.show', $batch) }}" wire:navigate class="btn-secondary">Jejak</a>
                                    <button type="button" wire:click="openOverride({{ $batch->id }})" class="btn-danger">
                                        Override
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '' || $filterUnitId !== '' || $filterStatus !== '' || $onlyOverrides)
                            <x-empty-state colspan="7"
                                           title="Tidak ada batch sesuai filter"
                                           description="Longgarkan kriteria pencarian atau reset filter untuk menampilkan seluruh batch.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Filter</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="7"
                                           title="Belum ada batch tercatat"
                                           description="Batch akan tersedia di sini setelah petugas CSSD mendata order dari unit." />
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->hasPages())
            <div class="border-t border-border-hairline p-4">
                {{ $batches->links() }}
            </div>
        @endif
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-border-hairline px-5 py-4">
            <h2 class="text-base font-semibold text-ink-primary">Riwayat override Admin terbaru</h2>
        </div>

        @if ($overrideLogs->isEmpty())
            <div class="px-5 py-10 text-center">
                <div class="text-sm font-medium text-ink-primary">Belum ada riwayat override Admin</div>
                <p class="mx-auto mt-1 max-w-md text-sm text-ink-secondary">
                    Semua koreksi status manual oleh Admin akan tercatat permanen di sini.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Batch</th>
                            <th>Perubahan</th>
                            <th>Admin</th>
                            <th>Alasan wajib</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($overrideLogs as $log)
                            <tr wire:key="ov-log-{{ $log->id }}">
                                <td class="whitespace-nowrap font-mono text-xs text-ink-muted">{{ $log->occurred_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('batches.show', $log->item_batch_id) }}" wire:navigate
                                       class="font-mono text-xs font-semibold text-brand hover:underline">
                                        {{ $log->itemBatch?->public_code }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap text-xs">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-ink-muted">{{ $log->from_status?->label() }}</span>
                                        <span class="text-ink-muted" aria-hidden="true">/</span>
                                        <x-state-pill :state="$log->to_status" />
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-xs text-ink-secondary">{{ $log->actorName() }}</td>
                                <td class="text-xs text-ink-primary">{{ $log->note }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-modal :show="$showOverrideModal" :title="'Override Status: ' . $overrideBatchCode">
        <form wire:submit="applyOverride" id="override-form" class="space-y-4">
            <div class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-950">
                Koreksi manual melewati alur scan biasa dan tercatat permanen sebagai audit override.
            </div>

            <div>
                <label for="ov-target" class="field-label">Status Tujuan Baru</label>
                <select id="ov-target" wire:model="targetStatus" class="field-input">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('targetStatus') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ov-reason" class="field-label">Alasan Override (Wajib)</label>
                <textarea id="ov-reason" wire:model="overrideReason" rows="3"
                          placeholder="Jelaskan alasan koreksi (mis. alat ditemukan di ruang bedah atau hilang saat stock opname)"
                          class="field-input"></textarea>
                @error('overrideReason') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
            <button type="submit" form="override-form" class="btn-danger" wire:loading.attr="disabled" wire:target="applyOverride">
                <span wire:loading.remove wire:target="applyOverride">Simpan Override</span>
                <span wire:loading wire:target="applyOverride">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
