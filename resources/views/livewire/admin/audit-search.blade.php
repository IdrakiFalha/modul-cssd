<div>
    <x-page-header title="Audit &amp; Koreksi Status Batch"
                   subtitle="Telusuri posisi seluruh batch alat medis atau lakukan override status dengan alasan wajib." />

    <div class="card p-5">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="audit-q" class="field-label">Cari Kode / Alat / Order</label>
                <input id="audit-q" type="text" wire:model.live.debounce.300ms="search"
                       placeholder="Mis. CSSD- atau DO- atau Gunting"
                       class="field-input">
            </div>

            <div>
                <label for="audit-unit" class="field-label">Unit Asal</label>
                <select id="audit-unit" wire:model.live="filterUnitId" class="field-input">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="audit-status" class="field-label">Status Batch</label>
                <select id="audit-status" wire:model.live="filterStatus" class="field-input">
                    <option value="">Semua Status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model.live="onlyOverrides"
                           class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    Hanya yang pernah di-override
                </label>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kode Batch</th>
                        <th>Alat / Set</th>
                        <th>Unit Asal</th>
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
                            <td>
                                <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                   class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                    {{ $batch->public_code }}
                                </a>
                            </td>
                            <td class="font-medium text-slate-900">
                                {{ $batch->displayName() }}
                                <span class="text-xs font-normal text-slate-500">({{ $batch->displayQuantity() }})</span>
                            </td>
                            <td>{{ $batch->originUnit->name }}</td>
                            <td class="font-mono text-xs text-slate-500">
                                {{ $batch->currentDeliveryOrder?->order_number ?? '—' }}
                            </td>
                            <td><x-state-pill :state="$status" /></td>
                            <td class="text-xs text-slate-500">{{ $batch->status_changed_at?->format('d/m/Y H:i') }}</td>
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
                        <x-empty-state colspan="7" title="Tidak ada batch sesuai filter" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->hasPages())
            <div class="mt-4">
                {{ $batches->links() }}
            </div>
        @endif
    </div>

    <div class="card mt-6">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Override Admin Terbaru</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Batch</th>
                        <th>Perubahan</th>
                        <th>Admin</th>
                        <th>Alasan Wajib</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overrideLogs as $log)
                        <tr wire:key="ov-log-{{ $log->id }}">
                            <td class="text-xs text-slate-500">{{ $log->occurred_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                <a href="{{ route('batches.show', $log->item_batch_id) }}" wire:navigate
                                   class="font-mono text-xs font-semibold text-teal-700 hover:underline">
                                    {{ $log->itemBatch?->public_code }}
                                </a>
                            </td>
                            <td class="text-xs">
                                {{ $log->from_status?->label() }} &rarr; <x-state-pill :state="$log->to_status" />
                            </td>
                            <td class="text-xs text-slate-700">{{ $log->actorName() }}</td>
                            <td class="text-xs text-slate-700">{{ $log->note }}</td>
                        </tr>
                    @empty
                        <x-empty-state colspan="5" title="Belum ada riwayat override Admin" />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-modal :show="$showOverrideModal" :title="'Override Status — ' . $overrideBatchCode">
        <form wire:submit="applyOverride" class="space-y-4">
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                Koreksi manual melewati state machine biasa dan tercatat permanen sebagai audit override.
            </div>

            <div>
                <label for="ov-target" class="field-label">Status Tujuan Baru</label>
                <select id="ov-target" wire:model="targetStatus" class="field-input">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('targetStatus') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ov-reason" class="field-label">Alasan Override (Wajib)</label>
                <textarea id="ov-reason" wire:model="overrideReason" rows="3"
                          placeholder="Jelaskan alasan koreksi (mis. alat ditemukan di ruang bedah / dinyatakan hilang saat stock opname)"
                          class="field-input"></textarea>
                @error('overrideReason') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeModal" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-danger">Simpan Override</button>
            </div>
        </form>
    </x-modal>
</div>
