<div>
    <x-page-header title="Buat Order Pengiriman"
                   :subtitle="'Kirim alat kotor dari ' . (auth()->user()->unit?->name ?? 'Unit') . ' ke CSSD'">
        <x-slot:actions>
            <a href="{{ route('unit.orders') }}" wire:navigate class="btn-secondary">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="field-label" for="courier_name">Nama Petugas Pengantar</label>
                    <input wire:model="courier_name" id="courier_name" type="text" class="field-input"
                           placeholder="Nama petugas yang mengantar alat ke CSSD">
                    @error('courier_name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="sent_at">Waktu Kirim</label>
                        <input wire:model="sent_at" id="sent_at" type="datetime-local" class="field-input stat-num">
                        @error('sent_at') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="box_count">Jumlah Box / Wadah</label>
                        <input wire:model="box_count" id="box_count" type="number" min="1" max="99" class="field-input stat-num">
                        @error('box_count') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="field-label" for="notes">Catatan (Opsional)</label>
                    <textarea wire:model="notes" id="notes" rows="3" class="field-input"
                              placeholder="Contoh: ada instrumen bedah cito atau wadah tertutup khusus"></textarea>
                    @error('notes') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-border-hairline pt-4">
                    <a href="{{ route('unit.orders') }}" wire:navigate class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Kirim Order ke CSSD</span>
                        <span wire:loading wire:target="save">Mengirim order...</span>
                    </button>
                </div>
            </form>
        </div>

        <aside class="card h-fit p-5">
            <h2 class="text-sm font-semibold text-ink-primary">Ketentuan pengiriman ke CSSD</h2>
            <p class="mt-2 text-sm text-ink-secondary">
                Nomor order dibuat otomatis (format <span class="whitespace-nowrap font-mono text-xs text-ink-primary">DO-YYYYMMDD-0001</span>) begitu formulir dikirim.
            </p>
            <p class="mt-2.5 text-sm text-ink-secondary">
                Unit cukup mencatat pengantar dan jumlah wadah. Pendataan rinci tiap set atau alat dilakukan oleh petugas CSSD saat box diterima secara fisik, lalu hasilnya langsung muncul di halaman detail order Anda.
            </p>
        </aside>
    </div>
</div>
