<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | SIM Alat CSSD RS Kemenkes Surabaya</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-kemenkes.svg') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-surface-page font-sans text-ink-primary antialiased">
    <main class="flex min-h-dvh w-full items-center justify-center p-4 sm:p-6">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
