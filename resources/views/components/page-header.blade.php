@props(['title', 'subtitle' => null])

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-2xl font-medium tracking-[-0.01em] text-ink-primary">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-ink-secondary">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
