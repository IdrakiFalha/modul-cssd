@props(['title', 'description' => null, 'colspan' => null])

@if ($colspan)
    <tr>
        <td colspan="{{ $colspan }}" class="px-4 py-12 text-center">
            <div class="text-sm font-medium text-ink-primary">{{ $title }}</div>
            @if ($description)
                <p class="mx-auto mt-1 max-w-md text-sm text-ink-secondary">{{ $description }}</p>
            @endif
            @if (isset($actions))
                <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $actions }}</div>
            @endif
        </td>
    </tr>
@else
    <div class="rounded-xl border border-border-hairline bg-surface-card px-5 py-8 text-center">
        <div class="text-sm font-medium text-ink-primary">{{ $title }}</div>
        @if ($description)
            <p class="mx-auto mt-1 max-w-md text-sm text-ink-secondary">{{ $description }}</p>
        @endif
        @if (isset($actions))
            <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $actions }}</div>
        @endif
    </div>
@endif
