@props([
    'subtle' => false, // true untuk halaman login agar gedung RS tetap jadi fokus utama
])

<div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
    {{-- Sapuan cahaya langit diagonal yang bergerak halus melintasi langit biru --}}
    <div class="bg-anim-sheen absolute -inset-x-1/3 -top-1/4 h-[95%] rounded-full bg-[radial-gradient(ellipse_at_center,rgba(210,245,255,0.42)_0%,rgba(56,189,248,0.16)_42%,transparent_72%)] {{ $subtle ? 'opacity-65' : 'opacity-90' }}"></div>

    {{-- Garis gelombang sutra mengalir di sisi kanan atas --}}
    <svg class="bg-anim-silk absolute -right-16 -top-8 w-[760px] max-w-none {{ $subtle ? 'opacity-55' : 'opacity-80' }}"
         viewBox="0 0 800 320" fill="none" preserveAspectRatio="none">
        <path d="M0 110 C180 15, 360 225, 560 115 C660 65, 740 135, 800 90" stroke="rgba(232,249,255,0.78)" stroke-width="1.6"/>
        <path d="M0 134 C190 38, 370 245, 570 138 C670 88, 745 152, 800 112" stroke="rgba(196,242,255,0.62)" stroke-width="1.3"/>
        <path d="M0 158 C200 62, 380 265, 580 162 C680 112, 750 172, 800 134" stroke="rgba(153,234,255,0.48)" stroke-width="1.1"/>
        <path d="M0 182 C210 86, 390 285, 590 186 C690 136, 755 190, 800 156" stroke="rgba(125,226,250,0.34)" stroke-width="1"/>
    </svg>

    {{-- Garis gelombang sutra kedua di sisi kiri tengah (terlihat di tepi kartu dan area kiri login) --}}
    <svg class="bg-anim-silk-alt absolute -left-24 top-1/4 w-[640px] max-w-none {{ $subtle ? 'opacity-45' : 'opacity-70' }}"
         viewBox="0 0 700 280" fill="none" preserveAspectRatio="none">
        <path d="M0 150 C160 70, 320 220, 500 130 C590 85, 650 130, 700 100" stroke="rgba(220,247,255,0.68)" stroke-width="1.5"/>
        <path d="M0 174 C170 94, 330 242, 510 152 C600 108, 655 150, 700 122" stroke="rgba(165,243,252,0.52)" stroke-width="1.2"/>
        <path d="M0 198 C180 118, 340 264, 520 174 C610 130, 660 170, 700 144" stroke="rgba(103,232,249,0.38)" stroke-width="1"/>
    </svg>

    {{-- Partikel cahaya halus mengambang naik seperti udara steril --}}
    <div class="absolute inset-0 {{ $subtle ? 'opacity-65' : 'opacity-90' }}">
        <span class="bg-anim-mote absolute left-[8%] bottom-[12%] h-2.5 w-2.5 rounded-full bg-white/65 shadow-[0_0_12px_rgba(207,250,254,0.85)]" style="animation-duration: 11s; animation-delay: 0s;"></span>
        <span class="bg-anim-mote absolute left-[18%] bottom-[6%] h-2 w-2 rounded-full bg-cyan-200/75 shadow-[0_0_10px_rgba(165,243,252,0.8)]" style="animation-duration: 14s; animation-delay: -3s;"></span>
        <span class="bg-anim-mote absolute left-[32%] bottom-[16%] h-1.5 w-1.5 rounded-full bg-white/60 shadow-[0_0_8px_rgba(255,255,255,0.8)]" style="animation-duration: 12s; animation-delay: -6s;"></span>
        <span class="bg-anim-mote absolute left-[48%] bottom-[10%] h-2 w-2 rounded-full bg-sky-100/70 shadow-[0_0_10px_rgba(186,230,253,0.8)]" style="animation-duration: 15s; animation-delay: -2s;"></span>
        <span class="bg-anim-mote absolute left-[64%] bottom-[14%] h-2.5 w-2.5 rounded-full bg-cyan-100/75 shadow-[0_0_12px_rgba(165,243,252,0.85)]" style="animation-duration: 10s; animation-delay: -4s;"></span>
        <span class="bg-anim-mote absolute left-[78%] bottom-[8%] h-2 w-2 rounded-full bg-white/70 shadow-[0_0_10px_rgba(255,255,255,0.85)]" style="animation-duration: 13s; animation-delay: -7s;"></span>
        <span class="bg-anim-mote absolute left-[91%] bottom-[18%] h-3 w-3 rounded-full bg-cyan-200/70 shadow-[0_0_14px_rgba(103,232,249,0.9)]" style="animation-duration: 12s; animation-delay: -5s;"></span>
        <span class="bg-anim-mote absolute left-[25%] bottom-[22%] h-1.5 w-1.5 rounded-full bg-amber-200/80 shadow-[0_0_10px_rgba(253,230,138,0.85)]" style="animation-duration: 16s; animation-delay: -9s;"></span>
        <span class="bg-anim-mote absolute left-[84%] bottom-[24%] h-2 w-2 rounded-full bg-amber-200/75 shadow-[0_0_10px_rgba(253,230,138,0.85)]" style="animation-duration: 11s; animation-delay: -1s;"></span>
    </div>

    {{-- Lapisan gelombang bawah 1: mengalir ke kiri dengan garis aksen emas RS Kemenkes --}}
    <div class="bg-anim-wave-slow absolute left-0 bottom-0 h-52 w-[200%] sm:h-68 {{ $subtle ? 'opacity-70' : 'opacity-90' }}">
        <svg class="h-full w-full" viewBox="0 0 2880 240" fill="none" preserveAspectRatio="none">
            <path d="M0,125 C240,45 480,190 720,120 C960,50 1200,190 1440,125 C1680,45 1920,190 2160,120 C2400,50 2640,190 2880,125 L2880,240 L0,240 Z"
                  fill="rgba(0, 206, 196, 0.28)" />
            <path d="M0,125 C240,45 480,190 720,120 C960,50 1200,190 1440,125 C1680,45 1920,190 2160,120 C2400,50 2640,190 2880,125"
                  stroke="rgba(252, 224, 122, 0.85)" stroke-width="2.5" />
        </svg>
    </div>

    {{-- Lapisan gelombang bawah 2: arah berlawanan untuk efek ombak paralaks nyata --}}
    <div class="bg-anim-wave-mid absolute left-0 -bottom-2 h-40 w-[200%] sm:h-52 {{ $subtle ? 'opacity-65' : 'opacity-85' }}">
        <svg class="h-full w-full" viewBox="0 0 2880 190" fill="none" preserveAspectRatio="none">
            <path d="M0,98 C300,162 420,34 720,98 C1020,162 1140,34 1440,98 C1740,162 1860,34 2160,98 C2460,162 2580,34 2880,98 L2880,190 L0,190 Z"
                  fill="rgba(6, 148, 212, 0.32)" />
            <path d="M0,98 C300,162 420,34 720,98 C1020,162 1140,34 1440,98 C1740,162 1860,34 2160,98 C2460,162 2580,34 2880,98"
                  stroke="rgba(207, 250, 254, 0.72)" stroke-width="2" />
        </svg>
    </div>
</div>
