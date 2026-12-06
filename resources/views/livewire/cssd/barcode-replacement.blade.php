<div>
    <x-page-header title="Ganti Barcode"
                   subtitle="Untuk label rusak/hilang, atau saat beberapa alat bersih dirakit menjadi satu set. Barcode lama tetap tersimpan sebagai riwayat." />

    @if ($newCode)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border-2 border-emerald-300 bg-emerald-50 p-4">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Barcode pengganti dibuat</div>
                <div class="mt-1 font-mono text-xl font-bold text-emerald-900">{{ $newCode }}</div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('cssd.labels', ['q' => $newCode]) }}" wire:navigate class="btn-primary">Cetak Label Baru</a>
                <button type="button" wire:click="dismissResult" class="btn-secondary">Tutup</button>
            </div>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-5">
        <div class="space-y-5 lg:col-span-3">
            <div class="card p-5">
                <div class="mb-4 flex gap-2">
                    @foreach ($modes as $value => $label)
                        <button type="button" wire:key="mode-{{ $value }}" wire:click="$set('mode', '{{ $value }}')"
                                @class([
                                    'rounded-lg border px-3 py-1.5 text-sm font-medium transition',
                                    'border-teal-600 bg-teal-50 text-teal-700' => $mode === $value,
                                    'border-slate-300 bg-white text-slate-600 hover:bg-slate-50' => $mode !== $value,
                                ])>{{ $label }}</button>
                    @endforeach
                </div>

                <form wire:submit="addCode" class="flex gap-2">
                    <div class="flex-1">
                        <label class="field-label" for="old-code">Barcode lama</label>
                        <input id="old-code" wire:model="codeInput" type="text" autocomplete="off" autofocus
                               placeholder="Pindai atau ketik, lalu Enter"
                               class="field-input font-mono uppercase tracking-wider">
                        @error('codeInput') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="self-end">
                        <button type="submit" class="btn-secondary">Tambah</button>
                    </div>
                </form>

                @if ($batches->isNotEmpty())
                    <ul class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($batches as $i => $batch)
                            <li wire:key="old-{{ $batch->id }}" class="flex items-center gap-3 px-3 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <div class="font-mono text-xs font-semibold text-slate-800">{{ $batch->public_code }}</div>
                                    <div class="truncate text-sm text-slate-600">
                                        {{ $batch->displayName() }} · {{ $batch->displayQuantity() }} · {{ $batch->originUnit->code }}
                                    </div>
                                </div>
                                <x-state-pill :state="\App\Enums\ItemBatchStatus::from($batch->status)" />
                                <button type="button" wire:click="removeCode({{ $i }})"
                                        class="rounded-md p-1 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Hapus dari daftar">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @error('oldCodes') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <form wire:submit="save" class="card space-y-4 p-5">
                @if ($mode === 'assemble')
                    <div>
                        <label class="field-label" for="set-id">Dirakit menjadi set</label>
                        <select id="set-id" wire:model="instrumentSetId" class="field-input">
                            <option value="">— Pilih set alat —</option>
                            @foreach ($setOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->code }} — {{ $opt->name }}</option>
                            @endforeach
                        </select>
                        @error('instrumentSetId') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="field-label" for="reason">Alasan penggantian</label>
                    <input id="reason" wire:model="reason" type="text" maxlength="500"
                           placeholder="{{ $mode === 'assemble' ? 'mis. Dirakit jadi Set Bedah Minor' : 'mis. Label rusak terkena uap' }}"
                           class="field-input">
                    @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs text-slate-400">
                        Barcode baru mewarisi tahap siklus barcode lama. Barcode lama tidak bisa dipakai lagi.
                    </p>
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">Buat Barcode Pengganti</button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="card p-5 text-sm text-slate-600">
                <h2 class="mb-2 text-sm font-semibold text-slate-900">Kapan memakai ini?</h2>
                <dl class="space-y-3">
                    <div>
                        <dt class="font-medium text-slate-800">Cetak Ulang Label</dt>
                        <dd class="text-xs text-slate-500">Satu barcode lama menjadi satu barcode baru dengan isi sama. Untuk label rusak, hilang, atau tidak terbaca.</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-800">Rakit Jadi Set</dt>
                        <dd class="text-xs text-slate-500">Beberapa batch lepasan yang sudah bersih dirakit menjadi satu set. Semua barcode lama harus di tahap dan unit asal yang sama.</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
