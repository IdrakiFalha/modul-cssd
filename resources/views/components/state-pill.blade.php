@props(['state'])

{{-- Menerima enum apa pun yang menyediakan label() dan colorClasses(). --}}
<span class="inline-flex items-center whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $state->colorClasses() }}">
    {{ $state->label() }}
</span>
