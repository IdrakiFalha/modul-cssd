@php
    $user = auth()->user();
    $unreadNotifications = $user->unreadNotifications()->count();

    $nav = match ($user->role) {
        \App\Enums\UserRole::Admin => [
            ['route' => 'admin.dashboard', 'label' => 'Dashboard'],
            ['route' => 'admin.units', 'label' => 'Unit'],
            ['route' => 'admin.items', 'label' => 'Katalog Alat'],
            ['route' => 'admin.instrument-sets', 'label' => 'Set Alat'],
            ['route' => 'admin.users', 'label' => 'Pengguna'],
            ['route' => 'admin.audit', 'label' => 'Audit'],
        ],
        \App\Enums\UserRole::CssdStaff => [
            ['route' => 'cssd.dashboard', 'label' => 'Dashboard'],
            ['route' => 'cssd.orders', 'label' => 'Order Masuk'],
            ['route' => 'cssd.labels', 'label' => 'Cetak Label'],
            ['route' => 'cssd.scan', 'label' => 'Stasiun Scan'],
            ['route' => 'cssd.barcode-replacement', 'label' => 'Ganti Barcode'],
            ['route' => 'cssd.distribution', 'label' => 'Distribusi'],
        ],
        \App\Enums\UserRole::Nakes => [
            ['route' => 'unit.dashboard', 'label' => 'Dashboard'],
            ['route' => 'unit.orders', 'label' => 'Order Saya'],
            ['route' => 'unit.orders.create', 'label' => 'Buat Order'],
            ['route' => 'unit.pickups', 'label' => 'Pengambilan'],
        ],
    };
@endphp

<header x-data="{ open: false }"
        @keydown.escape.window="open = false"
        class="sticky top-0 z-30 border-b border-border-hairline bg-surface-card shadow-md shadow-[#002855]/14 print:hidden">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex min-h-16 items-center justify-between gap-3 py-2">
            <div class="flex min-w-0 items-center gap-4 xl:gap-6">
                <a href="{{ route($user->role->homeRoute()) }}" wire:navigate
                   class="flex shrink-0 items-center gap-3 rounded-lg py-1">
                    <x-brand-logo variant="nav" :priority="true" />
                    <span class="hidden border-l border-border-hairline pl-3 text-sm font-medium leading-tight text-ink-primary xl:block" translate="no">
                        SIM Alat CSSD
                        <span class="block text-xs font-normal text-ink-muted">Pelacakan Sterilisasi</span>
                    </span>
                </a>

                <nav aria-label="Navigasi utama" class="hidden items-center gap-1 lg:flex">
                    @foreach ($nav as $link)
                        @php
                            $isActive = request()->routeIs($link['route']);
                        @endphp
                        <a href="{{ route($link['route']) }}" wire:navigate
                           @if ($isActive) aria-current="page" @endif
                           @class([
                               'nav-link-bar relative inline-flex min-h-11 items-center whitespace-nowrap rounded-lg px-3 py-2 text-sm transition-[background-color,color,transform] duration-150 active:scale-[0.97]',
                               'bg-brand-tint font-semibold text-brand-ink' => $isActive,
                               'font-medium text-ink-secondary hover:bg-surface-subtle hover:text-ink-primary' => ! $isActive,
                           ])>
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                @php
                    $notifActive = request()->routeIs('notifications');
                @endphp
                <a href="{{ route('notifications') }}" wire:navigate
                   aria-label="{{ $unreadNotifications > 0 ? 'Notifikasi, ' . $unreadNotifications . ' belum dibaca' : 'Notifikasi' }}"
                   @if ($notifActive) aria-current="page" @endif
                   @class([
                       'group relative inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-lg border px-2.5 py-2 text-sm font-medium transition-[background-color,border-color,transform,box-shadow] duration-150 hover:-translate-y-0.5 hover:shadow-sm active:translate-y-0 active:scale-[0.96]',
                       'border-brand bg-brand-tint text-brand-ink' => $notifActive,
                       'border-border-control bg-[#f6fbff] text-ink-primary hover:bg-white' => ! $notifActive,
                   ])>
                    <svg class="bell-ring h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($unreadNotifications > 0)
                        <span class="stat-num inline-flex min-w-5 items-center justify-center rounded-md bg-brand px-1.5 py-0.5 text-xs font-medium text-white">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </a>

                <div class="hidden text-right sm:block">
                    <div class="text-sm font-medium text-ink-primary">{{ $user->name }}</div>
                    <div class="text-xs text-ink-muted">
                        {{ $user->role->label() }}@if ($user->unit) · {{ $user->unit->name }} @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                    @csrf
                    <button type="submit" class="btn-secondary !px-3.5">
                        Keluar
                    </button>
                </form>

                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-controls="mobile-nav-menu"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-border-control bg-[#f6fbff] px-3 py-2 text-sm font-medium text-ink-primary transition-[background-color,transform] duration-150 hover:bg-white active:scale-[0.97] lg:hidden">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="!open" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="open" x-cloak stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span>Menu</span>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-nav-menu"
         x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="border-t border-border-hairline bg-surface-card lg:hidden">
        <div class="space-y-3 px-4 py-4">
            <div class="rounded-lg border border-border-hairline bg-surface-subtle px-3 py-2.5 sm:hidden">
                <div class="text-sm font-medium text-ink-primary">{{ $user->name }}</div>
                <div class="text-xs text-ink-muted">
                    {{ $user->role->label() }}@if ($user->unit) · {{ $user->unit->name }} @endif
                </div>
            </div>

            <nav aria-label="Navigasi mobile" class="space-y-1">
                @foreach ($nav as $link)
                    @php
                        $isActive = request()->routeIs($link['route']);
                    @endphp
                    <a href="{{ route($link['route']) }}" wire:navigate
                       @click="open = false"
                       @if ($isActive) aria-current="page" @endif
                       @class([
                           'flex min-h-11 items-center rounded-lg px-3 py-2 text-sm transition-colors duration-150',
                           'bg-brand-tint/70 font-semibold text-brand-ink' => $isActive,
                           'font-medium text-ink-secondary hover:bg-surface-subtle hover:text-ink-primary' => ! $isActive,
                       ])>
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="border-t border-border-hairline pt-3 sm:hidden">
                @csrf
                <button type="submit" class="btn-secondary w-full">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</header>
