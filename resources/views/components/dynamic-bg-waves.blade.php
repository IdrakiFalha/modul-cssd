{{--
    Latar gelombang animasi (ide dari "Pembaruan UI" tim), warna dipetakan ke
    palet teal situs RS. Dipakai di atas permukaan gelap: hero dashboard dan
    latar foto halaman login. Hanya dekorasi: aria-hidden, tidak bisa diklik,
    disembunyikan saat cetak, dan semua animasi mati saat reduce motion
    (lihat .bg-anim-* di resources/css/app.css).

    subtle  : gelombang lebih tipis (mis. di atas foto gedung RS)
    compact : gelombang bawah lebih rendah (untuk hero yang ditimpa kartu statistik)
--}}
@props([
    'subtle' => false,
    'compact' => false,
])

<div {{ $attributes->class('pointer-events-none absolute inset-0 overflow-hidden print:hidden') }} aria-hidden="true">
    {{-- Sapuan cahaya diagonal --}}
    <div @class([
        'bg-anim-sheen absolute -inset-x-1/3 -top-1/4 h-[95%] rounded-full bg-radial from-teal-100/35 via-sky-300/10 to-transparent',
        'opacity-60' => $subtle,
        'opacity-90' => ! $subtle,
    ])></div>

    {{-- Garis sutra kanan atas --}}
    <svg @class(['bg-anim-silk absolute -right-16 -top-8 w-[760px] max-w-none', 'opacity-50' => $subtle, 'opacity-75' => ! $subtle])
         viewBox="0 0 800 320" fill="none" preserveAspectRatio="none">
        <path class="stroke-teal-50/80" d="M0 110 C180 15, 360 225, 560 115 C660 65, 740 135, 800 90" stroke-width="1.6"/>
        <path class="stroke-teal-100/60" d="M0 134 C190 38, 370 245, 570 138 C670 88, 745 152, 800 112" stroke-width="1.3"/>
        <path class="stroke-teal-200/45" d="M0 158 C200 62, 380 265, 580 162 C680 112, 750 172, 800 134" stroke-width="1.1"/>
        <path class="stroke-teal-300/35" d="M0 182 C210 86, 390 285, 590 186 C690 136, 755 190, 800 156" stroke-width="1"/>
    </svg>

    {{-- Garis sutra kiri tengah --}}
    <svg @class(['bg-anim-silk-alt absolute -left-24 top-1/4 w-[640px] max-w-none', 'opacity-40' => $subtle, 'opacity-65' => ! $subtle])
         viewBox="0 0 700 280" fill="none" preserveAspectRatio="none">
        <path class="stroke-teal-50/70" d="M0 150 C160 70, 320 220, 500 130 C590 85, 650 130, 700 100" stroke-width="1.5"/>
        <path class="stroke-teal-100/50" d="M0 174 C170 94, 330 242, 510 152 C600 108, 655 150, 700 122" stroke-width="1.2"/>
        <path class="stroke-teal-200/40" d="M0 198 C180 118, 340 264, 520 174 C610 130, 660 170, 700 144" stroke-width="1"/>
    </svg>

    {{-- Partikel cahaya naik perlahan --}}
    <div @class(['absolute inset-0', 'opacity-60' => $subtle, 'opacity-90' => ! $subtle])>
        @foreach ([
            ['left-[8%] bottom-[12%] size-2.5 bg-white/60', '11s', '0s'],
            ['left-[22%] bottom-[6%] size-2 bg-teal-100/70', '14s', '-3s'],
            ['left-[38%] bottom-[16%] size-1.5 bg-white/55', '12s', '-6s'],
            ['left-[55%] bottom-[10%] size-2 bg-teal-50/70', '15s', '-2s'],
            ['left-[70%] bottom-[14%] size-2.5 bg-teal-100/70', '10s', '-4s'],
            ['left-[86%] bottom-[8%] size-2 bg-white/65', '13s', '-7s'],
            ['left-[30%] bottom-[22%] size-1.5 bg-amber-200/75', '16s', '-9s'],
            ['left-[80%] bottom-[24%] size-2 bg-amber-200/70', '11s', '-1s'],
        ] as [$classes, $duration, $delay])
            <span class="bg-anim-mote absolute rounded-full {{ $classes }}" style="animation-duration: {{ $duration }}; animation-delay: {{ $delay }};"></span>
        @endforeach
    </div>

    {{-- Gelombang bawah 1: ke kiri, dengan garis aksen emas logo --}}
    <div @class([
        'bg-anim-wave-slow absolute bottom-0 left-0 w-[200%]',
        'h-20 sm:h-28' => $compact,
        'h-40 sm:h-56' => ! $compact,
        'opacity-70' => $subtle,
        'opacity-90' => ! $subtle,
    ])>
        <svg class="size-full" viewBox="0 0 2880 240" fill="none" preserveAspectRatio="none">
            <path class="fill-teal-400/25" d="M0,125 C240,45 480,190 720,120 C960,50 1200,190 1440,125 C1680,45 1920,190 2160,120 C2400,50 2640,190 2880,125 L2880,240 L0,240 Z"/>
            <path class="stroke-amber-200/80" d="M0,125 C240,45 480,190 720,120 C960,50 1200,190 1440,125 C1680,45 1920,190 2160,120 C2400,50 2640,190 2880,125" stroke-width="2.5"/>
        </svg>
    </div>

    {{-- Gelombang bawah 2: arah berlawanan (paralaks) --}}
    <div @class([
        'bg-anim-wave-mid absolute -bottom-2 left-0 w-[200%]',
        'h-16 sm:h-20' => $compact,
        'h-32 sm:h-44' => ! $compact,
        'opacity-65' => $subtle,
        'opacity-85' => ! $subtle,
    ])>
        <svg class="size-full" viewBox="0 0 2880 190" fill="none" preserveAspectRatio="none">
            <path class="fill-sky-600/30" d="M0,98 C300,162 420,34 720,98 C1020,162 1140,34 1440,98 C1740,162 1860,34 2160,98 C2460,162 2580,34 2880,98 L2880,190 L0,190 Z"/>
            <path class="stroke-teal-50/70" d="M0,98 C300,162 420,34 720,98 C1020,162 1140,34 1440,98 C1740,162 1860,34 2160,98 C2460,162 2580,34 2880,98" stroke-width="2"/>
        </svg>
    </div>
</div>
