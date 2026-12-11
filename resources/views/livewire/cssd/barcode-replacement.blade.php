<div>
    <x-page-header title="Ganti Barcode"
                   subtitle="Untuk label rusak atau hilang, atau saat beberapa alat bersih dirakit menjadi satu set. Barcode lama tetap tersimpan sebagai riwayat." />

    @if ($newCode)
        <div role="status" aria-live="polite"
             class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border-2 border-emerald-400 bg-emerald-50 p-4">
            <div>
                <div class="text-xs font-semibold text-emerald-900">Barcode pengganti dibuat</div>
                <div class="mt-1 font-mono text-xl font-semibold text-emerald-950">{{ $newCode }}</div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cssd.labels', ['q' => $newCode]) }}" wire:navigate class="btn-primary">Cetak Label Baru</a>
                <button type="button" wire:click="dismissResult" class="btn-secondary">Tutup</button>
            </div>
        </div>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-5">
        <div class="card divide-y divide-border-hairline lg:col-span-3">
            <div class="p-5">
                <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Pilih mode ganti barcode">
                    @foreach ($modes as $value => $label)
                        <button type="button"
                                wire:key="mode-{{ $value }}"
                                wire:click="$set('mode', '{{ $value }}')"
                                aria-pressed="{{ $mode === $value ? 'true' : 'false' }}"
                                @class([
                                    'inline-flex min-h-11 items-center rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors duration-150',
                                    'border-brand bg-brand-tint text-brand-ink' => $mode === $value,
                                    'border-border-control bg-white text-ink-secondary hover:bg-surface-subtle hover:text-ink-primary' => $mode !== $value,
                                ])>{{ $label }}</button>
                    @endforeach
                </div>

                <form wire:submit="addCode" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label class="field-label" for="old-code">Barcode Lama</label>
                        <input id="old-code" wire:model="codeInput" type="text" autocomplete="off" autofocus
                               placeholder="Pindai atau ketik kode, lalu Enter"
                               class="field-input font-mono uppercase tracking-wider">
                        @error('codeInput') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-secondary shrink-0" wire:loading.attr="disabled" wire:target="addCode">
                        <span wire:loading.remove wire:target="addCode">Tambah</span>
                        <span wire:loading wire:target="addCode">Memeriksa...</span>
                    </button>
                </form>

                @if ($batches->isNotEmpty())
                    <ul class="mt-4 divide-y divide-border-hairline/70 rounded-lg border border-border-hairline">
                        @foreach ($batches as $i => $batch)
                            <li wire:key="old-{{ $batch->id }}" class="flex items-center gap-3 px-3.5 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <div class="font-mono text-xs font-semibold text-ink-primary">{{ $batch->public_code }}</div>
                                    <div class="truncate text-sm text-ink-secondary">
                                        {{ $batch->displayName() }} · {{ $batch->displayQuantity() }} · {{ $batch->originUnit->code }}
                                    </div>
                                </div>
                                <x-state-pill :state="\App\Enums\ItemBatchStatus::from($batch->status)" />
                                <button type="button"
                                        wire:click="removeCode({{ $i }})"
                                        aria-label="Hapus {{ $batch->public_code }} dari daftar"
                                        class="btn-icon shrink-0 hover:bg-red-50 hover:text-red-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @error('oldCodes') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>

            <form wire:submit="save" class="space-y-4 p-5">
                @if ($mode === 'assemble')
                    <div>
                        <label class="field-label" for="set-id">Dirakit Menjadi Set</label>
                        <select id="set-id" wire:model="instrumentSetId" class="field-input">
                            <option value="">Pilih set alat</option>
                            @foreach ($setOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->code }} - {{ $opt->name }}</option>
                            @endforeach
                        </select>
                        @error('instrumentSetId') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="field-label" for="reason">Alasan Penggantian</label>
                    <input id="reason" wire:model="reason" type="text" maxlength="500"
                           placeholder="{{ $mode === 'assemble' ? 'Contoh: Dirakit jadi Set Bedah Minor' : 'Contoh: Label rusak terkena uap' }}"
                           class="field-input">
                    @error('reason') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-hairline pt-4">
                    <p class="text-xs text-ink-secondary">
                        Barcode baru mewarisi tahap siklus barcode lama. Barcode lama tidak bisa dipakai lagi.
                    </p>
                    <button type="submit" class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Buat Barcode Pengganti</span>
                        <span wire:loading wire:target="save">Memproses...</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="card p-5 text-sm text-ink-secondary">
                <h2 class="mb-3 text-base font-semibold text-ink-primary">Kapan memakai fitur ini</h2>
                <dl class="space-y-3">
                    <div>
                        <dt class="font-medium text-ink-primary">Cetak Ulang Label</dt>
                        <dd class="mt-0.5 text-xs text-ink-secondary">Satu barcode lama menjadi satu barcode baru dengan isi sama. Untuk label rusak, hilang, atau tidak terbaca.</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-ink-primary">Rakit Jadi Set</dt>
                        <dd class="mt-0.5 text-xs text-ink-secondary">Beberapa batch lepasan yang sudah bersih dirakit menjadi satu set. Semua barcode lama harus di tahap dan unit asal yang sama.</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
