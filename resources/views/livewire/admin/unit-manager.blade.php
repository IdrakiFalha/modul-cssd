<div>
    <x-page-header title="Unit / Ruangan" subtitle="Daftar unit pengirim alat ke CSSD, termasuk IBS dan CSSD sendiri">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn-primary">Tambah Unit</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-hairline p-4">
            <div class="w-full sm:max-w-xs">
                <label for="unit-search" class="sr-only">Cari nama atau kode unit</label>
                <input id="unit-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off"
                       placeholder="Cari nama atau kode unit…"
                       class="field-input">
            </div>
            <span wire:loading wire:target="search,resetFilters" class="text-xs text-ink-muted" role="status">Memuat daftar unit…</span>
        </div>

        <div wire:loading wire:target="search,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="5" :cols="5" />
        </div>

        <div class="overflow-x-auto transition-opacity duration-150"
             wire:loading.remove wire:target="search,resetFilters,gotoPage,previousPage,nextPage"
             wire:loading.class="opacity-60" wire:target="toggleActive">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama unit</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $unit)
                        <tr wire:key="unit-{{ $unit->id }}">
                            <td class="font-mono text-xs text-ink-muted">{{ $unit->code }}</td>
                            <td class="font-medium text-ink-primary">{{ $unit->name }}</td>
                            <td>{{ $unit->type->label() }}</td>
                            <td><x-status-pill :active="$unit->is_active" /></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $unit->id }})" class="btn-secondary">Ubah</button>
                                    <button type="button" wire:click="toggleActive({{ $unit->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleActive({{ $unit->id }})"
                                            class="{{ $unit->is_active ? 'btn-danger' : 'btn-secondary' }}">
                                        {{ $unit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '')
                            <x-empty-state colspan="5"
                                           title="Unit tidak ditemukan"
                                           description="Tidak ada unit yang cocok dengan kata kunci pencarian saat ini.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Pencarian</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="5"
                                           title="Belum ada data unit"
                                           description="Tambahkan unit atau ruangan pengirim alat agar dapat membuat order sterilisasi.">
                                <x-slot:actions>
                                    <button type="button" wire:click="create" class="btn-primary">Tambah Unit</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($units->hasPages())
            <div class="border-t border-border-hairline p-4">{{ $units->links() }}</div>
        @endif
    </div>

    <x-modal :show="$showForm" :title="$editingId ? 'Ubah Unit' : 'Tambah Unit'">
        <form wire:submit="save" id="unit-form" class="space-y-4">
            <div>
                <label class="field-label" for="unit-code">Kode Unit</label>
                <input wire:model="code" id="unit-code" type="text" class="field-input" placeholder="Contoh: IBS-01">
                @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="field-label" for="unit-name">Nama Unit</label>
                <input wire:model="name" id="unit-name" type="text" class="field-input" placeholder="Contoh: Instalasi Bedah Sentral">
                @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="field-label" for="unit-type">Jenis Unit</label>
                <select wire:model="type" id="unit-type" class="field-input">
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink-primary">
                <input wire:model="is_active" type="checkbox" class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                <span>Unit aktif</span>
            </label>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="$dispatch('close-modal')" class="btn-secondary">Batal</button>
            <button type="submit" form="unit-form" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Unit</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
