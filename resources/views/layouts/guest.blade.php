<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#004A8F">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | SIM Alat CSSD RS Kemenkes Surabaya</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-kemenkes.svg') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="relative min-h-dvh overflow-x-clip bg-[#004A8F] font-sans text-ink-primary antialiased">
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
        <img src="{{ asset('images/login-bg-rs-kemenkes-surabaya.jpg') }}"
             alt=""
             width="1920"
             height="1080"
             fetchpriority="high"
             class="bg-anim-drift-subtle h-full w-full object-cover object-[75%_center] lg:object-right">
        <div class="absolute inset-0 bg-[#002855]/35 lg:bg-gradient-to-r lg:from-[#002855]/35 lg:via-[#004A8F]/10 lg:to-transparent"></div>
        <x-dynamic-bg-waves :subtle="true" />
    </div>

    <main class="page-enter relative z-10 mx-auto flex min-h-dvh w-full max-w-7xl items-center justify-center px-4 py-6 sm:px-6 lg:justify-start lg:px-10 xl:px-14">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
