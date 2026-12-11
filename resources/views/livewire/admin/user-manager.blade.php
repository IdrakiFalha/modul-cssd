<div>
    <x-page-header title="Pengguna"
                   subtitle="Akun internal dibuat oleh Admin, tanpa pendaftaran mandiri">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn-primary">Tambah Pengguna</button>
        </x-slot:actions>
    </x-page-header>

    @error('general')
        <div role="alert" class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 border-b border-border-hairline p-4">
            <div class="w-full sm:max-w-xs">
                <label for="user-search" class="sr-only">Cari nama atau email pengguna</label>
                <input id="user-search" wire:model.live.debounce.300ms="search" type="search"
                       autocomplete="off" spellcheck="false"
                       placeholder="Cari nama atau email…"
                       class="field-input">
            </div>

            <div class="w-full sm:max-w-xs">
                <label for="user-filter-role" class="sr-only">Filter peran pengguna</label>
                <select id="user-filter-role" wire:model.live="filterRole" class="field-input">
                    <option value="">Semua peran</option>
                    @foreach ($roleOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <span wire:loading wire:target="search,filterRole,resetFilters" class="text-xs text-ink-muted" role="status">Memuat daftar pengguna…</span>
        </div>

        <div wire:loading wire:target="search,filterRole,resetFilters,gotoPage,previousPage,nextPage">
            <x-table-skeleton :rows="5" :cols="6" />
        </div>

        <div class="overflow-x-auto transition-opacity duration-150"
             wire:loading.remove wire:target="search,filterRole,resetFilters,gotoPage,previousPage,nextPage"
             wire:loading.class="opacity-60" wire:target="toggleActive">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="font-medium text-ink-primary">
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="ml-1.5 rounded-md bg-brand-tint px-2 py-0.5 text-xs font-medium text-brand-ink">Anda</span>
                                @endif
                            </td>
                            <td class="text-ink-secondary">{{ $user->email }}</td>
                            <td>{{ $user->role->label() }}</td>
                            <td>{{ $user->unit?->name ?? '-' }}</td>
                            <td><x-status-pill :active="$user->is_active" /></td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="edit({{ $user->id }})" class="btn-secondary">Ubah</button>
                                    @if ($user->id !== auth()->id())
                                        <button type="button" wire:click="toggleActive({{ $user->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="toggleActive({{ $user->id }})"
                                                class="{{ $user->is_active ? 'btn-danger' : 'btn-secondary' }}">
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        @if ($search !== '' || $filterRole !== '')
                            <x-empty-state colspan="6"
                                           title="Pengguna tidak ditemukan"
                                           description="Ubah kata kunci atau reset filter peran untuk melihat semua akun.">
                                <x-slot:actions>
                                    <button type="button" wire:click="resetFilters" class="btn-secondary">Reset Filter</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @else
                            <x-empty-state colspan="6"
                                           title="Belum ada data pengguna"
                                           description="Tambahkan akun untuk petugas CSSD atau tenaga kesehatan unit.">
                                <x-slot:actions>
                                    <button type="button" wire:click="create" class="btn-primary">Tambah Pengguna</button>
                                </x-slot:actions>
                            </x-empty-state>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-border-hairline p-4">{{ $users->links() }}</div>
        @endif
    </div>

    <x-modal :show="$showForm" :title="$editingId ? 'Ubah Pengguna' : 'Tambah Pengguna'">
        <form wire:submit="save" id="user-form" class="space-y-4">
            <div>
                <label class="field-label" for="user-name">Nama Lengkap</label>
                <input wire:model="name" id="user-name" type="text" class="field-input" placeholder="Nama lengkap petugas">
                @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="field-label" for="user-email">Email</label>
                <input wire:model="email" id="user-email" type="email" class="field-input" placeholder="nama@rskemenkes.go.id">
                @error('email') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="user-role">Peran</label>
                    <select wire:model.live="role" id="user-role" class="field-input">
                        @foreach ($roleOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="field-label" for="user-unit">Unit Asal</label>
                    <select wire:model="unit_id" id="user-unit" class="field-input" @disabled(! $roleNeedsUnit)>
                        <option value="">{{ $roleNeedsUnit ? 'Pilih unit' : 'Tidak terikat unit' }}</option>
                        @foreach ($unitOptions as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    @error('unit_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    @unless ($roleNeedsUnit)
                        <p class="mt-1 text-xs text-ink-muted">Admin memiliki akses lintas unit.</p>
                    @endunless
                </div>
            </div>

            <div>
                <label class="field-label" for="user-password">
                    Kata Sandi
                    @if ($editingId)
                        <span class="font-normal text-ink-muted">(kosongkan bila tidak diubah)</span>
                    @endif
                </label>
                <input wire:model="password" id="user-password" type="password" class="field-input"
                       autocomplete="new-password" placeholder="Minimal 8 karakter">
                @error('password') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink-primary">
                <input wire:model="is_active" type="checkbox" class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                <span>Akun aktif</span>
            </label>
        </form>

        <x-slot:footer>
            <button type="button" wire:click="$dispatch('close-modal')" class="btn-secondary">Batal</button>
            <button type="submit" form="user-form" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan Pengguna</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </x-slot:footer>
    </x-modal>
</div>
