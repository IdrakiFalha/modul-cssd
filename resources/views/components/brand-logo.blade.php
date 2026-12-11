@props([
    'variant' => 'nav', // nav | login | print | footer
    'priority' => false,
])

@php
    $logoFile = public_path('images/logo-rs-kemenkes-surabaya.jpg');
    $hasLogoFile = is_file($logoFile);

    // Rasio 5:2 memotong margin putih atas-bawah gambar 16:9 secara presisi tanpa memotong logo.
    $dimensions = match ($variant) {
        'login' => ['box' => 'h-16 w-40', 'w' => 160, 'h' => 64, 'svg' => 'h-12 w-12'],
        'print' => ['box' => 'h-11 w-[110px]', 'w' => 110, 'h' => 44, 'svg' => 'h-9 w-9'],
        'footer' => ['box' => 'h-8 w-20', 'w' => 80, 'h' => 32, 'svg' => 'h-6 w-6'],
        default => ['box' => 'h-10 w-[100px]', 'w' => 100, 'h' => 40, 'svg' => 'h-8 w-8'],
    };
@endphp

@if ($hasLogoFile)
    <span class="inline-flex shrink-0 items-center overflow-hidden mix-blend-multiply {{ $dimensions['box'] }}">
        <img src="{{ asset('images/logo-rs-kemenkes-surabaya.jpg') }}"
             alt="Logo Kemenkes RS Surabaya"
             width="{{ $dimensions['w'] }}"
             height="{{ $dimensions['h'] }}"
             @if ($priority) fetchpriority="high" @endif
             class="h-full w-full object-cover object-center brightness-[1.03] contrast-[1.03]">
    </span>
@else
    <span class="inline-flex shrink-0 items-center gap-2">
        <svg class="{{ $dimensions['svg'] }} shrink-0" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M17 24H23V40H17C12.58 40 9 36.42 9 32C9 27.58 12.58 24 17 24Z" fill="#0FB29A" stroke="#0B2C30" stroke-width="1.6"/>
            <path d="M25 14C25 9.58 28.58 6 33 6C37.42 6 41 9.58 41 14V18L25 31V14Z" fill="#0FB29A" stroke="#0B2C30" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M25 33L41 46V50C41 54.42 37.42 58 33 58C28.58 58 25 54.42 25 50V33Z" fill="#0FB29A" stroke="#0B2C30" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M28 31L41 20V31H28Z" fill="#C6D92D" stroke="#0B2C30" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M28 33H41V44L28 33Z" fill="#C6D92D" stroke="#0B2C30" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M43 16C48.52 16 53 20.48 53 26C53 28.45 52.1 30.68 50.6 32.4L48.5 31H43V16Z" fill="#C6D92D" stroke="#0B2C30" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M43 33H48.5L50.6 31.6C52.1 33.32 53 35.55 53 38C53 43.52 48.52 48 43 48V33Z" fill="#C6D92D" stroke="#0B2C30" stroke-width="1.6" stroke-linejoin="round"/>
        </svg>
        <span class="leading-tight">
            <span class="block text-xs font-semibold text-[#0E7490]">Kemenkes</span>
            <span class="block text-sm font-semibold text-[#0D5C63]">RS Surabaya</span>
        </span>
    </span>
@endif
