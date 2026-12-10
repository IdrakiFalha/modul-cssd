<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SIM Alat CSSD' }} — RS Kemenkes Surabaya</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-192.png') }}" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- TomSelect CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    @livewireStyles
    @stack('styles')
</head>
<body class="bg-ambient h-full font-sans text-slate-800 antialiased">

@auth
    <x-toast-stack />
@endauth

<div class="min-h-full flex flex-col md:flex-row">
    @auth
        @include('partials.navbar')
    @endauth

    <main class="min-w-0 flex-1 px-3 py-6 sm:px-6 lg:px-8 print:max-w-none print:p-0">
        <div class="mx-auto w-full max-w-content">
        @if (session('status'))
            {{-- x-init dispatch bikin pesan yang sama juga muncul sebagai pop-up
                 mengambang di atas layar (lihat x-toast-stack), bukan cuma banner
                 diam di sini — supaya aksi seperti "Order terkirim" atau "Pendataan
                 disimpan" (yang redirect ke halaman lain) dapat feedback pop-up yang
                 sama seperti aksi scan. --}}
            <div x-data x-init="$dispatch('toast', { type: 'success', message: @js(session('status')) })"
                 class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 print:hidden">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}

        @auth
            <footer class="glass mt-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/60 px-5 py-4 shadow-card print:hidden">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/kemenkes-logo.png') }}" alt="" class="h-7 w-auto shrink-0">
                    <span class="text-caption text-slate-600">SIM Alat CSSD · Instalasi Sterilisasi Sentral</span>
                </div>
                <span class="text-caption text-slate-600">RS Kemenkes Surabaya</span>
            </footer>
        @endauth
        </div>
    </main>
</div>

<!-- TomSelect JS -->
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
@livewireScripts
@stack('scripts')
</body>
</html>
