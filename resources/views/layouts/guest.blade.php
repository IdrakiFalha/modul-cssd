<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — SIM Alat CSSD RS Kemenkes Surabaya</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-192.png') }}" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="relative min-h-dvh overflow-x-clip bg-teal-900 font-sans text-slate-800 antialiased">
    {{-- Latar: foto gedung RS Kemenkes Surabaya + lapisan teal agar kartu login tetap kontras,
         lalu gelombang tipis (ide "Pembaruan UI" tim). Murni dekorasi. --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <img src="{{ asset('images/login-bg-rs-kemenkes-surabaya.jpg') }}" alt=""
             class="bg-anim-drift-subtle size-full object-cover object-[70%_center]">
        <div class="absolute inset-0 bg-teal-900/45 lg:bg-transparent lg:bg-linear-to-r lg:from-teal-900/70 lg:via-teal-900/20 lg:to-transparent"></div>
        <x-dynamic-bg-waves subtle />
    </div>

    <div class="relative flex min-h-dvh items-center justify-center p-3 lg:justify-start lg:pl-[8vw]">
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
