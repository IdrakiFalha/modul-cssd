@props(['active' => true, 'labelOn' => 'Aktif', 'labelOff' => 'Nonaktif'])

<span @class([
    'inline-flex items-center whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset',
    'bg-emerald-50 text-emerald-900 ring-emerald-300' => $active,
    'bg-slate-100 text-slate-700 ring-slate-300' => ! $active,
])>
    {{ $active ? $labelOn : $labelOff }}
</span>
