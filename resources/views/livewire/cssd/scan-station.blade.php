<div x-data="scanStation">
    <x-page-header title="Stasiun Scan" subtitle="Pilih stasiun tempat Anda bekerja, lalu pindai label QR pada kemasan" />

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" role="group" aria-label="Pilih stasiun kerja CSSD">
        @foreach ($stations as $s)
            @php
                $isSelected = $current === $s;
            @endphp
            <button type="button"
                    wire:key="st-{{ $s->value }}"
                    wire:click="selectStation('{{ $s->value }}')"
                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                    @class([
                        'flex min-h-11 flex-col justify-between rounded-xl border-2 p-3.5 text-left transition-colors duration-150',
                        'border-brand bg-brand-tint' => $isSelected,
                        'border-border-hairline bg-surface-card hover:border-border-control' => ! $isSelected,
                    ])>
                <div>
                    <div class="text-sm font-semibold text-ink-primary">{{ $s->label() }}</div>
                    <p class="mt-1 text-xs text-ink-secondary">{{ $s->description() }}</p>
                </div>
                <div class="mt-2.5">
                    <x-state-pill :state="$s->zone()" />
                </div>
            </button>
        @endforeach
    </div>

    @if (! $current)
        <x-empty-state title="Belum ada stasiun dipilih"
                       description="Pilih salah satu stasiun di atas supaya pemindaian tahu status tujuannya." />
    @else
        <div class="mb-5">
            <x-cssd-flow-strip :active-stage="$current->targetStatus()->flowStage()" />
        </div>

        <div class="grid gap-5 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-3">
                <div class="card p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline pb-3">
                        <div>
                            <h2 class="text-base font-semibold text-ink-primary">{{ $current->label() }}</h2>
                            <p class="text-sm text-ink-secondary">
                                Status tujuan: <strong class="font-semibold text-ink-primary">{{ $current->targetStatus()->label() }}</strong>
                            </p>
                        </div>
                        <x-state-pill :state="$current->zone()" />
                    </div>

                    {{-- wire:ignore menjaga elemen video kamera dan fokus input tidak ter-reset oleh Livewire. --}}
                    <div wire:ignore>
                        <label class="field-label" for="code-input">Kode label (scanner fisik atau ketik, lalu Enter)</label>
                        <input id="code-input" x-ref="codeInput" x-model="manual" @keydown="onKeydown($event)"
                               type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                               placeholder="CSSD-XXXXXXXX" class="field-input font-mono text-base uppercase tracking-wider">

                        <div class="mt-4">
                            <button type="button" @click="toggleCamera()" class="btn-secondary">
                                <span x-text="cameraOn ? 'Matikan Kamera' : 'Pindai dengan Kamera'"></span>
                            </button>
                            <p x-show="cameraError" x-cloak x-text="cameraError" class="field-error" role="alert"></p>
                        </div>

                        <div x-show="cameraOn" x-cloak class="mt-3 overflow-hidden rounded-lg bg-slate-950">
                            <video x-ref="video" class="mx-auto max-h-80 w-full object-contain" muted playsinline></video>
                        </div>
                    </div>
                </div>

                @if ($feedback)
                    @php
                        $tone = match ($feedback['type']) {
                            'success' => 'border-emerald-400 bg-emerald-50 text-emerald-950',
                            'duplicate' => 'border-sky-400 bg-sky-50 text-sky-950',
                            default => 'border-red-400 bg-red-50 text-red-950',
                        };
                    @endphp
                    <div class="rounded-xl border-2 p-4 {{ $tone }}" role="status" aria-live="polite">
                        <div class="text-sm font-semibold">{{ $feedback['title'] }}</div>
                        @if ($feedback['code'])
                            <div class="mt-1 font-mono text-lg font-semibold">{{ $feedback['code'] }}</div>
                        @endif
                        @if ($feedback['name'])
                            <div class="text-sm font-medium">{{ $feedback['name'] }}</div>
                        @endif
                        <p class="mt-1 text-sm">{{ $feedback['message'] }}</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-2">
                <div class="card overflow-hidden">
                    <div class="border-b border-border-hairline px-5 py-3.5">
                        <h2 class="text-base font-semibold text-ink-primary">Scan terakhir (sesi ini)</h2>
                    </div>

                    @forelse ($recent as $i => $row)
                        @php
                            $rowStatusLabel = match ($row['type']) {
                                'success' => 'Berhasil',
                                'duplicate' => 'Duplikat',
                                default => 'Ditolak',
                            };
                            $rowBadgeClass = match ($row['type']) {
                                'success' => 'bg-emerald-50 text-emerald-900 ring-emerald-300',
                                'duplicate' => 'bg-sky-50 text-sky-900 ring-sky-300',
                                default => 'bg-red-50 text-red-800 ring-red-300',
                            };
                        @endphp
                        <div wire:key="recent-{{ $i }}-{{ $row['time'] }}" class="flex items-start gap-3 border-b border-border-hairline/70 px-5 py-3 last:border-0">
                            <span class="mt-0.5 shrink-0 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $rowBadgeClass }}">
                                {{ $rowStatusLabel }}
                            </span>
                            <div class="min-w-0 flex-1 text-sm">
                                <div class="font-mono text-xs font-semibold text-ink-primary">{{ $row['code'] }}</div>
                                <div class="truncate text-xs text-ink-secondary">{{ $row['name'] ?: $row['text'] }}</div>
                            </div>
                            <span class="stat-num shrink-0 font-mono text-xs text-ink-muted">{{ $row['time'] }}</span>
                        </div>
                    @empty
                        <div class="p-5">
                            <x-empty-state title="Belum ada pemindaian"
                                           description="Pindai atau ketik kode label QR di kolom sebelah kiri." />
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
