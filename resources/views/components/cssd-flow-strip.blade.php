@props([
    'activeStage' => null, // dirty | clean | sterile | unit | inactive
    'counts' => null,      // optional: ['dirty' => int, 'clean' => int, 'sterile' => int, 'unit' => int]
    'notes' => [],         // optional per-stage caption
])

@php
    $stages = [
        [
            'key' => 'dirty',
            'label' => 'Zona Kotor',
            'defaultNote' => 'Masuk, cuci, kering, cek kebersihan',
            'dotClass' => 'bg-amber-600',
        ],
        [
            'key' => 'clean',
            'label' => 'Zona Bersih',
            'defaultNote' => 'Siap kemas, kemas, steril, cek steril',
            'dotClass' => 'bg-sky-700',
        ],
        [
            'key' => 'sterile',
            'label' => 'Zona Steril',
            'defaultNote' => 'Rak steril dan siap distribusi',
            'dotClass' => 'bg-brand',
        ],
        [
            'key' => 'unit',
            'label' => 'Unit Layanan',
            'defaultNote' => 'Diterima dan dipakai di unit',
            'dotClass' => 'bg-emerald-700',
        ],
    ];

    $orderMap = ['dirty' => 1, 'clean' => 2, 'sterile' => 3, 'unit' => 4];
    $currentPos = $activeStage ? ($orderMap[$activeStage] ?? 0) : 0;
@endphp

<div class="card overflow-hidden" aria-label="Ringkasan alur 4 zona sterilisasi CSSD">
    <ol class="grid divide-y divide-border-hairline sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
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
                    'px-5 py-4 transition-colors duration-150',
                    'bg-brand-tint/75' => $isCurrent,
                    'bg-surface-card hover:bg-white/60' => ! $isCurrent,
                    'sm:border-b sm:border-border-hairline lg:border-b-0' => $loop->index < 2,
                    'sm:border-r sm:border-border-hairline lg:border-r-0' => $loop->index % 2 === 0,
                ])>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-2 text-xs font-medium text-ink-secondary">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $stage['dotClass'] }}" aria-hidden="true"></span>
                        {{ $stage['label'] }}
                    </span>

                    @if ($isCurrent)
                        <span class="text-xs font-semibold text-brand-ink">Aktif</span>
                    @elseif ($isPassed)
                        <span class="text-xs text-ink-muted">Selesai</span>
                    @endif
                </div>

                @if ($count !== null)
                    <div @class([
                        'stat-num mt-2 text-3xl tracking-tight',
                        'font-semibold text-ink-primary' => $count > 0,
                        'font-normal text-ink-muted' => $count === 0,
                    ])>
                        {{ $count }}
                    </div>
                @endif

                <p class="mt-1 text-xs leading-relaxed text-ink-muted">{{ $caption }}</p>
            </li>
        @endforeach
    </ol>
</div>
