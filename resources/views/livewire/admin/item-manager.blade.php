<div>
    <x-page-header title="Katalog Alat"
                   subtitle="Jenis alat medis yang diproses CSSD beserta panduan sensitivitas bahannya">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn-primary">Tambah Alat</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 border-b border-border-hairline p-4">
            <div class="w-full sm:max-w-xs">
                <label for="item-search" class="sr-only">Cari nama, kode, atau kategori alat</label>
                <input id="item-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off"
                       placeholder="Cari nama, kode, atau kategori…"
                       class="field-input">
            </div>

            <div class="w-full sm:max-w-xs">
                <label for="item-filter-sens" class="sr-only">Filter sensitivitas bahan</label>
                <select id="item-filter-sens" wire:model.live="filterSensitivity" class="field-input">
                    <option value="">Semua sensitivitas</option>
                    @foreach ($sensitivityOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <span wire:loading wire:target="search,filterSensitivity,resetFilters" class="text-xs text-ink-muted" role="status">Memuat katalog alat…</span>
        </div>

        <div wire:loading wire:target="search,filterSensitivity,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="6" :cols="6" />
        </div>

        <div class="overflow-x-auto transition-opacity duration-150"
             wire:loading.remove wire:target="search,filterSensitivity,resetFilters,gotoPage,previousPage,nextPage"
             wire:loading.class="opacity-60" wire:target="toggleActive">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama alat</th>
                        <th>Kategori</th>
                        <th>Sensitivitas bahan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr wire:key="item-{{ $item->id }}">
                            <td class="font-mono text-xs text-ink-muted">{{ $item->code }}</td>
                            <td class="font-medium text-ink-primary">{{ $item->name }}</td>
                            <td>{{ $item->category ?? '-' }}</td>
                            <td>
                                <div class="text-ink-primary">{{ $item->material_sensitivity->label() }}</div>
                                <div class="text-xs text-ink-muted">{{ $item->material_sensitivity->cleaningMethod() }}</div>
                            </td>
                            <td><x-status-pill :active="$item->is_active" /></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $item->id }})" class="btn-secondary">Ubah</button>
                                    <button type="button" wire:click="toggleActive({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleActive({{ $item->id }})"
                                            class="{{ $item->is_active ? 'btn-danger' : 'btn-secondary' }}">
                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '' || $filterSensitivity !== '')
                            <x-empty-state colspan="6"
                                           title="Alat tidak ditemukan"
                                           description="Ubah kata kunci atau reset filter sensitivitas untuk melihat seluruh katalog.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Filter</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="6"
                                           title="Belum ada data alat"
                                           description="Tambahkan katalog alat medis agar petugas CSSD dapat mendata kiriman unit.">
                                <x-slot:actions>
                                    <button type="button" wire:click="create" class="btn-primary">Tambah Alat</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-border-hairline p-4">{{ $items->links() }}</div>
        @endif
    </div>

    <x-modal :show="$showForm" :title="$editingId ? 'Ubah Alat' : 'Tambah Alat'">
        <form wire:submit="save" id="item-form" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="item-code">Kode Alat</label>
                    <input wire:model="code" id="item-code" type="text" class="field-input" placeholder="Contoh: ALT-017">
                    @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="field-label" for="item-category">Kategori</label>
                    <input wire:model="category" id="item-category" type="text" class="field-input" placeholder="Contoh: Klem">
                    @error('category') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="field-label" for="item-name">Nama Alat</label>
                <input wire:model="name" id="item-name" type="text" class="field-input" placeholder="Contoh: Klem Pean Lurus 16 cm">
                @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="field-label" for="item-sens">Sensitivitas Bahan</label>
                <select wire:model.live="material_sensitivity" id="item-sens" class="field-input">
                    @foreach ($sensitivityOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('material_sensitivity') <p class="field-error" role="alert">{{ $message }}</p> @enderror

                @if ($selectedSensitivity)
                    <div class="mt-2 rounded-lg border border-border-hairline bg-surface-subtle p-3 text-xs text-ink-secondary">
                        <div><span class="font-medium text-ink-primary">Pembersihan:</span> {{ $selectedSensitivity->cleaningMethod() }}</div>
                        <div class="mt-1"><span class="font-medium text-ink-primary">Pengeringan:</span> {{ $selectedSensitivity->dryingMethod() }}</div>
                        <p class="mt-1.5 text-ink-muted">Panduan SOP: sistem tidak mengunci metode, keputusan tetap di petugas CSSD.</p>
                    </div>
                @endif
            </div>

            <div>
                <label class="field-label" for="item-notes">Catatan</label>
                <textarea wire:model="notes" id="item-notes" rows="2" class="field-input" placeholder="Opsional"></textarea>
                @error('notes') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink-primary">
                <input wire:model="is_active" type="checkbox" class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                <span>Alat aktif</span>
            </label>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="$dispatch('close-modal')" class="btn-secondary">Batal</button>
            <button type="submit" form="item-form" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Alat</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
