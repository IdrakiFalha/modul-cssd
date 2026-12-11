@props([
    'rows' => 5,
    'cols' => 5,
])

@php
    $widths = ['w-24', 'w-40', 'w-28', 'w-20', 'w-24', 'w-16', 'w-20', 'w-24'];
@endphp

<div {{ $attributes->merge(['class' => 'divide-y divide-border-hairline/75']) }}
     role="status"
     aria-live="polite"
     aria-label="Memuat data…">
    <div class="hidden gap-4 bg-surface-subtle px-4 py-3 sm:flex">
        @for ($c = 0; $c < $cols; $c++)
            <div class="skeleton-shimmer h-3.5 {{ $widths[$c % count($widths)] }}"></div>
        @endfor
    </div>

    @for ($r = 0; $r < $rows; $r++)
        <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-4">
            <div class="flex flex-1 flex-wrap items-center gap-4">
                <div class="skeleton-shimmer h-4 w-24"></div>
                <div class="skeleton-shimmer h-4 {{ $r % 2 === 0 ? 'w-44' : 'w-36' }}"></div>
                @if ($cols >= 4)
                    <div class="skeleton-shimmer hidden h-4 w-28 sm:block"></div>
                @endif
                @if ($cols >= 5)
                    <div class="skeleton-shimmer hidden h-5 w-24 rounded-md md:block"></div>
                @endif
                @if ($cols >= 6)
                    <div class="skeleton-shimmer hidden h-4 w-20 lg:block"></div>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <div class="skeleton-shimmer h-9 w-20 rounded-lg"></div>
            </div>
        </div>
    @endfor
    <span class="sr-only">Memuat data…</span>
</div>
