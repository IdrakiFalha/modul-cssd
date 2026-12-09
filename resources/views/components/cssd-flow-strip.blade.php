@props([
    'activeStage' => null, // dirty | clean | sterile | unit | inactive
    'counts' => null,      // optional: ['dirty' => int, 'clean' => int, 'sterile' => int, 'unit' => int]
    'notes' => [],         // optional per-stage caption
])

@php
    $stages = [
        [
            'key' => 'dirty',
            'step' => '01',
            'label' => 'Zona Kotor',
            'defaultNote' => 'Masuk, cuci, kering, cek kebersihan',
            'activeClass' => 'border-amber-400 bg-amber-50 text-amber-950',
            'barClass' => 'bg-amber-600',
        ],
        [
            'key' => 'clean',
            'step' => '02',
            'label' => 'Zona Bersih',
            'defaultNote' => 'Siap kemas, kemas, steril, cek steril',
            'activeClass' => 'border-sky-400 bg-sky-50 text-sky-950',
            'barClass' => 'bg-sky-700',
        ],
        [
            'key' => 'sterile',
            'step' => '03',
            'label' => 'Zona Steril',
            'defaultNote' => 'Rak steril dan siap distribusi',
            'activeClass' => 'border-teal-500 bg-brand-tint text-brand-ink',
            'barClass' => 'bg-brand',
        ],
        [
            'key' => 'unit',
            'step' => '04',
            'label' => 'Unit Layanan',
            'defaultNote' => 'Diterima dan dipakai di unit',
            'activeClass' => 'border-emerald-500 bg-emerald-50 text-emerald-950',
            'barClass' => 'bg-emerald-700',
        ],
    ];

    $orderMap = ['dirty' => 1, 'clean' => 2, 'sterile' => 3, 'unit' => 4];
    $currentPos = $activeStage ? ($orderMap[$activeStage] ?? 0) : 0;
@endphp

<div class="card p-4" aria-label="Alur 4 zona sterilisasi CSSD">
    <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stages as $stage)
            @php
                $pos = $orderMap[$stage['key']];
                $isCurrent = $activeStage === $stage['key'];
                $isPassed = $currentPos > 0 && $pos < $currentPos;
                $count = is_array($counts) ? ($counts[$stage['key']] ?? null) : null;
                $caption = $notes[$stage['key']] ?? $stage['defaultNote'];
            @endphp
            <li @if ($isCurrent) aria-current="step" @endif
                @class([
                    'relative overflow-hidden rounded-lg border px-3.5 py-3 transition-colors duration-150',
                    $stage['activeClass'] => $isCurrent,
                    'border-border-hairline bg-surface-card' => ! $isCurrent,
                ])>
                <span class="absolute inset-x-0 top-0 h-1 {{ $isCurrent || $count !== null ? $stage['barClass'] : ($isPassed ? 'bg-slate-400' : 'bg-border-hairline') }}" aria-hidden="true"></span>

                <div class="flex items-center justify-between gap-2 pt-0.5">
                    <span class="text-xs font-medium text-ink-secondary">
                        <span class="font-mono text-ink-muted">{{ $stage['step'] }}</span>
                        {{ $stage['label'] }}
                    </span>
                    @if ($isCurrent)
                        <span class="rounded-md bg-white/80 px-1.5 py-0.5 text-xs font-medium text-ink-primary ring-1 ring-inset ring-black/10">
                            Posisi kini
                        </span>
                    @elseif ($isPassed)
                        <span class="text-xs text-ink-muted">Lewat</span>
                    @endif
                </div>

                @if ($count !== null)
                    <div class="stat-num mt-2 text-2xl font-medium text-ink-primary">{{ $count }}</div>
                @endif

                <div class="mt-1 text-xs text-ink-muted">{{ $caption }}</div>
            </li>
        @endforeach
    </ol>
</div>
