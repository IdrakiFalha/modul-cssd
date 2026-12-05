<div>
    <x-page-header title="Buat Order Pengiriman"
                   :subtitle="'Kirim alat kotor dari ' . (auth()->user()->unit?->name ?? 'Unit') . ' ke CSSD.'">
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
                    @error('courier_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="sent_at">Waktu Kirim</label>
                        <input wire:model="sent_at" id="sent_at" type="datetime-local" class="field-input">
                        @error('sent_at') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="box_count">Jumlah Box / Wadah</label>
                        <input wire:model="box_count" id="box_count" type="number" min="1" max="99" class="field-input">
                        @error('box_count') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="field-label" for="notes">Catatan (Opsional)</label>
                    <textarea wire:model="notes" id="notes" rows="3" class="field-input"
                              placeholder="Mis. ada instrumen bedah cito atau wadah tertutup khusus"></textarea>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <a href="{{ route('unit.orders') }}" wire:navigate class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Kirim Order ke CSSD</button>
                </div>
            </form>
        </div>

        <div class="card h-fit p-5">
            <h2 class="text-sm font-semibold text-slate-900">Alur Pengiriman Unit</h2>
            <ol class="mt-3 space-y-2.5 text-sm text-slate-600">
                <li class="flex gap-2">
                    <span class="font-semibold text-teal-700">1.</span>
                    <span>Isi data pengantar, waktu kirim, dan jumlah box alat kotor.</span>
                </li>
                <li class="flex gap-2">
                    <span class="font-semibold text-teal-700">2.</span>
                    <span>Nomor order dibuat otomatis (mis. <span class="font-mono text-xs">DO-YYYYMMDD-0001</span>).</span>
                </li>
                <li class="flex gap-2">
                    <span class="font-semibold text-teal-700">3.</span>
                    <span>Petugas CSSD akan melakukan pendataan fisik isi box setelah kiriman diterima.</span>
                </li>
            </ol>
        </div>
    </div>
</div>
