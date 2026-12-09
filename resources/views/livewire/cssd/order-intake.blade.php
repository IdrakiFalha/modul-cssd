<div>
    <x-page-header :title="'Order ' . $order->order_number"
                   :subtitle="$order->originUnit->name . ' · ' . $order->box_count . ' box · dikirim ' . $order->sent_at->format('d/m/Y H:i')">
        <x-slot:actions>
            <a href="{{ route('cssd.orders') }}" wire:navigate class="btn-secondary">Kembali</a>
            @if ($batches->isNotEmpty())
                <a href="{{ route('cssd.labels', ['order' => $order->id]) }}" wire:navigate class="btn-primary">Cetak Label</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            @if ($canRecord)
                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Pendataan barang</h2>
                        <p class="mt-0.5 text-sm text-ink-secondary">
                            Hitung fisik isi kiriman, lalu catat per set atau per barang.
                        </p>
                    </div>

                    <form wire:submit="save">
                        <div class="space-y-3 p-5">
                            @error('lines') <p class="field-error" role="alert">{{ $message }}</p> @enderror

                            @foreach ($lines as $index => $row)
                                <div wire:key="line-{{ $index }}" class="rounded-lg border border-border-hairline bg-surface-subtle/60 p-3.5">
                                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-start">
                                        <div class="w-full sm:w-36 sm:shrink-0">
                                            <label for="line-type-{{ $index }}" class="sr-only">Jenis baris {{ $index + 1 }}</label>
                                            <select id="line-type-{{ $index }}" wire:model.live="lines.{{ $index }}.line_type" class="field-input">
                                                <option value="set">Per Set</option>
                                                <option value="individual">Per Barang</option>
                                            </select>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            @if ($row['line_type'] === 'set')
                                                <label for="line-set-{{ $index }}" class="sr-only">Pilih set alat baris {{ $index + 1 }}</label>
                                                <select id="line-set-{{ $index }}" wire:model="lines.{{ $index }}.instrument_set_id" class="field-input">
                                                    <option value="">Pilih set alat</option>
                                                    @foreach ($setOptions as $opt)
                                                        <option value="{{ $opt->id }}">{{ $opt->code }} - {{ $opt->name }}</option>
                                                    @endforeach
                                                </select>
                                                @error("lines.{$index}.instrument_set_id") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                                            @else
                                                <label for="line-item-{{ $index }}" class="sr-only">Pilih alat baris {{ $index + 1 }}</label>
                                                <select id="line-item-{{ $index }}" wire:model="lines.{{ $index }}.item_id" class="field-input">
                                                    <option value="">Pilih alat</option>
                                                    @foreach ($itemOptions as $opt)
                                                        <option value="{{ $opt->id }}">{{ $opt->code }} - {{ $opt->name }}</option>
                                                    @endforeach
                                                </select>
                                                @error("lines.{$index}.item_id") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                                            @endif
                                        </div>

                                        <div class="flex items-start gap-2">
                                            <div class="w-24 shrink-0">
                                                <label for="line-qty-{{ $index }}" class="sr-only">Jumlah baris {{ $index + 1 }}</label>
                                                <input id="line-qty-{{ $index }}" wire:model="lines.{{ $index }}.quantity" type="number" min="1"
                                                       class="field-input stat-num" placeholder="Qty">
                                                @error("lines.{$index}.quantity") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                                            </div>

                                            <button type="button" wire:click="removeLine({{ $index }})"
                                                    aria-label="Hapus baris {{ $index + 1 }}"
                                                    class="btn-icon shrink-0 hover:bg-red-50 hover:text-red-700">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="mt-2.5">
                                        <label for="line-notes-{{ $index }}" class="sr-only">Catatan baris {{ $index + 1 }}</label>
                                        <input id="line-notes-{{ $index }}" wire:model="lines.{{ $index }}.notes" type="text"
                                               class="field-input text-xs" placeholder="Catatan baris (opsional, mis. gagang retak)">
                                    </div>

                                    <p class="mt-2 text-xs text-ink-secondary">
                                        @if ($row['line_type'] === 'set')
                                            Akan dibuat <strong class="font-semibold text-ink-primary">{{ max(1, (int) $row['quantity']) }} label QR</strong> (tiap set mendapat label sendiri).
                                        @else
                                            Akan dibuat <strong class="font-semibold text-ink-primary">1 label QR</strong> berisi {{ max(1, (int) $row['quantity']) }} pcs dalam satu kemasan.
                                        @endif
                                    </p>
                                </div>
                            @endforeach

                            <button type="button" wire:click="addLine" class="btn-secondary w-full">Tambah Baris</button>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-hairline bg-surface-subtle px-5 py-3.5">
                            <p class="text-xs text-ink-secondary">
                                Setelah disimpan, unit otomatis diberi notifikasi dan dapat melihat rincian ini.
                            </p>
                            <button type="submit" class="btn-primary shrink-0" wire:loading.attr="disabled" wire:target="save">
                                <span wire:loading.remove wire:target="save">Simpan Pendataan</span>
                                <span wire:loading wire:target="save">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @if ($recordedLines->isNotEmpty())
                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Hasil pendataan</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            Oleh {{ $order->intakeRecordedBy?->name ?? '-' }}
                            @if ($order->intake_recorded_at) pada {{ $order->intake_recorded_at->format('d/m/Y H:i') }} @endif
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Jenis</th>
                                    <th>Nama</th>
                                    <th>Jumlah</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recordedLines as $line)
                                    <tr wire:key="rec-{{ $line->id }}">
                                        <td>{{ $line->line_type->label() }}</td>
                                        <td>
                                            <div class="font-medium text-ink-primary">{{ $line->subjectName() }}</div>
                                            <div class="font-mono text-xs text-ink-muted">{{ $line->subjectCode() }}</div>
                                        </td>
                                        <td>{{ $line->quantity }}</td>
                                        <td class="text-ink-secondary">{{ $line->notes ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-4">
                        <h2 class="text-base font-semibold text-ink-primary">Label yang dibuat ({{ $batches->count() }})</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Kode label</th>
                                    <th>Alat / set</th>
                                    <th>Jumlah</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($batches as $batch)
                                    <tr wire:key="b-{{ $batch->id }}">
                                        <td>
                                            <a href="{{ route('batches.show', $batch) }}" wire:navigate
                                               class="font-mono text-xs font-semibold text-brand hover:underline">
                                                {{ $batch->public_code }}
                                            </a>
                                        </td>
                                        <td class="font-medium text-ink-primary">{{ $batch->displayName() }}</td>
                                        <td>{{ $batch->displayQuantity() }}</td>
                                        <td><x-state-pill :state="$batch->statusEnum()" /></td>
                                        <td class="text-right">
                                            <a href="{{ route('cssd.labels', ['order' => $order->id, 'q' => $batch->public_code]) }}" wire:navigate
                                               class="btn-secondary">Cetak Label</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-ink-primary">Informasi order</h2>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-secondary">Status</dt>
                        <dd><x-state-pill :state="$order->status" /></dd>
                    </div>
                    @foreach ([
                        'Unit pengirim' => $order->originUnit->name,
                        'Petugas pengantar' => $order->courier_name,
                        'Dibuat oleh' => $order->submittedBy->name,
                        'Jam kirim' => $order->sent_at->format('d/m/Y H:i'),
                        'Jumlah box' => $order->box_count . ' box',
                    ] as $label => $value)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-secondary">{{ $label }}</dt>
                            <dd class="stat-num text-right font-medium text-ink-primary">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($order->notes)
                    <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
                        <span class="font-medium">Catatan unit:</span> {{ $order->notes }}
                    </div>
                @endif
            </div>

            @if ($canRecord)
                <div class="card border-sky-300 bg-sky-50/70 p-5">
                    <h2 class="text-sm font-semibold text-sky-950">Aturan pembuatan label</h2>
                    <ul class="mt-2 space-y-2 text-sm text-sky-900">
                        <li><strong class="font-semibold">Per Set:</strong> tiap set mendapat 1 label QR sendiri karena dikemas dan beredar terpisah.</li>
                        <li><strong class="font-semibold">Per Barang:</strong> alat lepasan sejenis digabung dalam 1 label QR berisi sejumlah pcs.</li>
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
