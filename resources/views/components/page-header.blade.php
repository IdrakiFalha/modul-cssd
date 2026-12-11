@props(['title', 'subtitle' => null])

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-2xl font-semibold tracking-[-0.01em] text-white drop-shadow-[0_1px_2px_rgba(0,28,64,0.45)] print:text-slate-900 print:drop-shadow-none">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-[#E4F2FE] drop-shadow-[0_1px_1px_rgba(0,28,64,0.35)] print:text-slate-700 print:drop-shadow-none">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
