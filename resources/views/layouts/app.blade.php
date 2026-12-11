<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#00529C">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SIM Alat CSSD' }} | RS Kemenkes Surabaya</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-kemenkes.svg') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="relative min-h-full overflow-x-clip bg-[#00529C] font-sans text-ink-primary antialiased print:bg-white">

<div class="pointer-events-none fixed inset-0 z-0 overflow-hidden print:hidden" aria-hidden="true">
    <img src="{{ asset('images/app-bg-rs-kemenkes-surabaya.jpg') }}"
         alt=""
         width="1920"
         height="1080"
         fetchpriority="high"
         class="bg-anim-drift h-full w-full object-cover object-center">
    <div class="absolute inset-0 bg-gradient-to-b from-[#003266]/34 via-[#004A8F]/16 to-[#003266]/28"></div>
    <x-dynamic-bg-waves />
</div>

<a href="#main-content" class="skip-link print:hidden">Lewati ke konten utama</a>

<div class="relative z-10 flex min-h-dvh flex-col">
    @auth
        @include('partials.navbar')
    @endauth

    <main id="main-content" tabindex="-1" class="page-enter mx-auto w-full max-w-7xl flex-1 scroll-mt-20 px-4 py-6 sm:px-6 lg:px-8 print:max-w-none print:p-0">
        @if (session('status'))
            <div role="status" aria-live="polite"
                 class="feedback-pop mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-300 bg-emerald-50/95 px-4 py-3 text-sm text-emerald-950 shadow-sm print:hidden">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-800" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path class="check-draw" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{ $slot }}
    </main>

    @auth
        <footer class="mt-10 border-t border-border-hairline bg-surface-card shadow-sm print:hidden">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <x-brand-logo variant="footer" />
                    <span class="text-xs text-ink-muted" translate="no">SIM Alat CSSD · Instalasi Sterilisasi Sentral</span>
                </div>
                <span class="text-xs text-ink-muted" translate="no">RS Kemenkes Surabaya</span>
            </div>
        </footer>
    @endauth
</div>

@livewireScripts
@stack('scripts')
</body>
</html>
