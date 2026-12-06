<div x-data="scanStation">
    <x-page-header title="Stasiun Scan" subtitle="Pilih stasiun tempat Anda bekerja, lalu pindai label QR pada kemasan." />

    {{-- Pemilihan stasiun --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($stations as $s)
            <button type="button" wire:key="st-{{ $s->value }}" wire:click="selectStation('{{ $s->value }}')"
                    @class([
                        'rounded-xl border-2 p-3 text-left transition',
                        'border-teal-600 bg-teal-50 shadow-sm' => $current === $s,
                        'border-slate-200 bg-white hover:border-slate-300' => $current !== $s,
                    ])>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-semibold text-slate-900">{{ $s->label() }}</span>
                    <x-state-pill :state="$s->zone()" />
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ $s->description() }}</p>
            </button>
        @endforeach
    </div>

    @if (! $current)
        <x-empty-state title="Belum ada stasiun dipilih"
                       description="Pilih salah satu stasiun di atas supaya pemindaian tahu status tujuannya." />
    @else
        <div class="grid gap-5 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-3">
                <div class="card p-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">{{ $current->label() }}</h2>
                            <p class="text-xs text-slate-500">Batch akan berpindah ke: <strong>{{ $current->targetStatus()->label() }}</strong></p>
                        </div>
                    </div>

                    {{-- wire:ignore: kamera & kolom input tidak boleh ikut dirender ulang Livewire --}}
                    <div wire:ignore>
                        <label class="field-label" for="code-input">Kode label (scanner fisik atau ketik, lalu Enter)</label>
                        <input id="code-input" x-ref="codeInput" x-model="manual" @keydown="onKeydown($event)"
                               type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                               placeholder="CSSD-XXXXXXXX" class="field-input font-mono text-base uppercase tracking-wider">

                        <div class="mt-4">
                            <button type="button" @click="toggleCamera()" class="btn-secondary">
                                <span x-text="cameraOn ? 'Matikan Kamera' : 'Pindai dengan Kamera'"></span>
                            </button>
                            <p x-show="cameraError" x-cloak x-text="cameraError" class="field-error"></p>
                        </div>

                        <div x-show="cameraOn" x-cloak class="mt-3 overflow-hidden rounded-lg bg-black">
                            <video x-ref="video" class="mx-auto max-h-80 w-full object-contain" muted playsinline></video>
                        </div>
                    </div>
                </div>

                {{-- Umpan balik scan terakhir --}}
                @if ($feedback)
                    @php
                        $tone = match ($feedback['type']) {
                            'success' => 'border-emerald-300 bg-emerald-50 text-emerald-900',
                            'duplicate' => 'border-sky-300 bg-sky-50 text-sky-900',
                            default => 'border-red-300 bg-red-50 text-red-900',
                        };
                    @endphp
                    <div class="rounded-xl border-2 p-4 {{ $tone }}" role="status" aria-live="polite">
                        <div class="text-xs font-semibold uppercase tracking-wide">{{ $feedback['title'] }}</div>
                        @if ($feedback['code'])
                            <div class="mt-1 font-mono text-lg font-bold">{{ $feedback['code'] }}</div>
                        @endif
                        @if ($feedback['name'])
                            <div class="text-sm font-medium">{{ $feedback['name'] }}</div>
                        @endif
                        <p class="mt-1 text-sm">{{ $feedback['message'] }}</p>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-2">
                <div class="card">
                    <div class="border-b border-slate-200 px-5 py-3">
                        <h2 class="text-sm font-semibold text-slate-900">Scan Terakhir (sesi ini)</h2>
                    </div>

                    @forelse ($recent as $i => $row)
                        <div wire:key="recent-{{ $i }}-{{ $row['time'] }}" class="flex items-start gap-3 border-b border-slate-100 px-5 py-2.5 last:border-0">
                            <span @class([
                                'mt-1.5 h-2 w-2 shrink-0 rounded-full',
                                'bg-emerald-500' => $row['type'] === 'success',
                                'bg-sky-500' => $row['type'] === 'duplicate',
                                'bg-red-500' => $row['type'] === 'error',
                            ])></span>
                            <div class="min-w-0 text-sm">
                                <div class="font-mono text-xs font-semibold text-slate-800">{{ $row['code'] }}</div>
                                <div class="truncate text-xs text-slate-500">{{ $row['name'] ?: $row['text'] }}</div>
                            </div>
                            <span class="ml-auto shrink-0 text-xs text-slate-400">{{ $row['time'] }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Belum ada pemindaian.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
