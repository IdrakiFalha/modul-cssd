@props(['title', 'subtitle' => null, 'hero' => false])

@if ($hero)
    {{-- Hero dashboard: kartu brand gelap + 2 blob dekoratif. Kartu statistik yang
         diberi class "hero-stats" tepat di bawahnya otomatis menimpa bagian bawah hero
         (lihat .page-hero di resources/css/app.css). --}}
    <div class="page-hero bg-hero relative mb-6 overflow-hidden rounded-2xl px-6 py-8 text-white shadow-lift sm:px-8 sm:py-10">
        <span class="pointer-events-none absolute -right-16 -top-20 size-64 rounded-full bg-emerald-700/40 blur-3xl" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-24 left-1/3 size-56 rounded-full bg-sky-700/40 blur-3xl" aria-hidden="true"></span>
        <x-dynamic-bg-waves compact />

        <div class="relative flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-heading-lg font-bold sm:text-display">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 text-small text-teal-50 sm:text-body">{{ $subtitle }}</p>
                @endif
            </div>

            @if (isset($actions))
                <div data-tour="header-actions" class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endif
        </div>

        {{-- Panel panduan di dalam hero, supaya kartu statistik tetap bisa menimpa bawah hero. --}}
        <x-page-guide class="relative mb-0 mt-6" />
    </div>
@else
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-heading-lg font-semibold text-slate-900">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-0.5 text-sm text-slate-600">{{ $subtitle }}</p>
            @endif
        </div>

        @if (isset($actions))
            <div data-tour="header-actions" class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endif
    </div>

    <x-page-guide />
@endif
