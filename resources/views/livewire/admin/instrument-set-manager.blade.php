<div>
    <x-page-header title="Set Alat"
                   subtitle="Paket alat siap pakai (mis. Set Bedah Minor) yang didata CSSD lewat jalur Per Set">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn-primary">Tambah Set</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-hairline p-4">
            <div class="w-full sm:max-w-xs">
                <label for="set-search" class="sr-only">Cari nama atau kode set</label>
                <input id="set-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off"
                       placeholder="Cari nama atau kode set…"
                       class="field-input">
            </div>
            <span wire:loading wire:target="search,resetFilters" class="text-xs text-ink-muted" role="status">Memuat daftar set…</span>
        </div>

        <div wire:loading wire:target="search,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="4" :cols="6" />
        </div>

        <div class="overflow-x-auto transition-opacity duration-150"
             wire:loading.remove wire:target="search,resetFilters,gotoPage,previousPage,nextPage"
             wire:loading.class="opacity-60" wire:target="toggleActive">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama set</th>
                        <th>Jenis alat</th>
                        <th>Total alat</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sets as $set)
                        <tr wire:key="set-{{ $set->id }}">
                            <td class="font-mono text-xs text-ink-muted">{{ $set->code }}</td>
                            <td>
                                <div class="font-medium text-ink-primary">{{ $set->name }}</div>
                                @if ($set->description)
                                    <div class="text-xs text-ink-muted">{{ $set->description }}</div>
                                @endif
                            </td>
                            <td>{{ $set->items_count }} jenis</td>
                            <td>{{ $set->totalItemCount() }} pcs</td>
                            <td><x-status-pill :active="$set->is_active" /></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $set->id }})" class="btn-secondary">Ubah</button>
                                    <button type="button" wire:click="toggleActive({{ $set->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleActive({{ $set->id }})"
                                            class="{{ $set->is_active ? 'btn-danger' : 'btn-secondary' }}">
                                        {{ $set->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '')
                            <x-empty-state colspan="6"
                                           title="Set alat tidak ditemukan"
                                           description="Tidak ada set yang cocok dengan kata kunci pencarian saat ini.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Pencarian</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="6"
                                           title="Belum ada data set alat"
                                           description="Tambahkan komposisi set instrumen agar petugas CSSD dapat mendata paket set.">
                                <x-slot:actions>
                                    <button type="button" wire:click="create" class="btn-primary">Tambah Set</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sets->hasPages())
            <div class="border-t border-border-hairline p-4">{{ $sets->links() }}</div>
        @endif
    </div>

    <x-modal :show="$showForm" :title="$editingId ? 'Ubah Set Alat' : 'Tambah Set Alat'" max-width="max-w-2xl">
        <form wire:submit="save" id="set-form" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="set-code">Kode Set</label>
                    <input wire:model="code" id="set-code" type="text" class="field-input" placeholder="Contoh: SET-THT">
                    @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="field-label" for="set-name">Nama Set</label>
                    <input wire:model="name" id="set-name" type="text" class="field-input" placeholder="Contoh: Set Bedah THT">
                    @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="field-label" for="set-desc">Keterangan</label>
                <textarea wire:model="description" id="set-desc" rows="2" class="field-input" placeholder="Opsional"></textarea>
                @error('description') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between gap-2">
                    <span class="field-label !mb-0">Isi Set</span>
                    <button type="button" wire:click="addRow" class="btn-secondary">Tambah Baris</button>
                </div>

                @error('setItems') <p class="field-error mb-2" role="alert">{{ $message }}</p> @enderror

                @if (empty($setItems))
                    <p class="rounded-lg border border-dashed border-border-control bg-surface-subtle px-3 py-4 text-center text-sm text-ink-secondary">
                        Belum ada isi. Klik Tambah Baris untuk menentukan alat di dalam set ini.
                    </p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($setItems as $index => $row)
                            <div wire:key="row-{{ $index }}" class="flex flex-col gap-2 rounded-lg border border-border-hairline bg-surface-subtle/70 p-2.5 sm:flex-row sm:items-start">
                                <div class="min-w-0 flex-1">
                                    <label for="set-item-{{ $index }}" class="sr-only">Pilih alat baris {{ $index + 1 }}</label>
                                    <select id="set-item-{{ $index }}" wire:model="setItems.{{ $index }}.item_id" class="field-input">
                                        <option value="">Pilih alat</option>
                                        @foreach ($itemOptions as $opt)
                                            <option value="{{ $opt->id }}">{{ $opt->code }} - {{ $opt->name }}</option>
                                        @endforeach
                                    </select>
                                    @error("setItems.{$index}.item_id") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                                </div>

                                <div class="flex items-start gap-2">
                                    <div class="w-24 shrink-0">
                                        <label for="set-qty-{{ $index }}" class="sr-only">Jumlah alat baris {{ $index + 1 }}</label>
                                        <input id="set-qty-{{ $index }}" wire:model="setItems.{{ $index }}.quantity" type="number" min="1"
                                               class="field-input stat-num" placeholder="Qty">
                                        @error("setItems.{$index}.quantity") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                                    </div>

                                    <button type="button" wire:click="removeRow({{ $index }})"
                                            aria-label="Hapus baris {{ $index + 1 }}"
                                            class="btn-icon shrink-0 hover:bg-red-50 hover:text-red-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink-primary">
                <input wire:model="is_active" type="checkbox" class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                <span>Set aktif</span>
            </label>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="$dispatch('close-modal')" class="btn-secondary">Batal</button>
            <button type="submit" form="set-form" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Set</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
