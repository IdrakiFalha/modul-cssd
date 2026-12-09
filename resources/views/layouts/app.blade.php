<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SIM Alat CSSD' }} | RS Kemenkes Surabaya</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-kemenkes.svg') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="h-full bg-surface-page font-sans text-ink-primary antialiased">

<a href="#main-content" class="skip-link print:hidden">Lewati ke konten utama</a>

<div class="flex min-h-full flex-col">
    @auth
        @include('partials.navbar')
    @endauth

    <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 print:max-w-none print:p-0">
        @if (session('status'))
            <div role="status" aria-live="polite"
                 class="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 print:hidden">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-800" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{ $slot }}
    </main>

    @auth
        <footer class="mt-10 border-t border-border-hairline bg-surface-card print:hidden">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <x-brand-logo variant="footer" />
                    <span class="text-xs text-ink-muted">SIM Alat CSSD · Instalasi Sterilisasi Sentral</span>
                </div>
                <span class="text-xs text-ink-muted">RS Kemenkes Surabaya</span>
            </div>
        </footer>
    @endauth
</div>

@livewireScripts
@stack('scripts')
</body>
</html>
