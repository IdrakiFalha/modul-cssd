{{--
    Panel "Panduan: <halaman>" + tombol tur interaktif. Isi diambil dari
    resources/guides/panduan-halaman.php (teks) dan tur-halaman.php (langkah tur)
    berdasarkan nama route. Halaman tanpa entri tidak menampilkan apa pun.

    wire:ignore: halaman yang memakai wire:poll tidak boleh menutup kembali
    panel yang sedang dibuka pengguna saat Livewire me-render ulang.
--}}
@php
    $routeName = \App\Support\PageGuides::currentRoute();
    $guide = \App\Support\PageGuides::guide($routeName);
    $tour = \App\Support\PageGuides::tour($routeName);
    $next = $guide['next'] ?? null;
    $nextUrl = $next && \Illuminate\Support\Facades\Route::has($next[0]) ? route($next[0]) : null;
@endphp

@if ($guide)
    <div wire:ignore data-tour="page-guide" {{ $attributes->class('page-guide relative mb-5 text-slate-800 print:hidden') }}
         x-data="{
             key: @js('cssd-panduan:' . $routeName),
             open: true,
             init() {
                 try { this.open = localStorage.getItem(this.key) !== 'tutup'; } catch (e) {}
             },
             remember(isOpen) {
                 try { localStorage.setItem(this.key, isOpen ? 'buka' : 'tutup'); } catch (e) {}
             },
         }">
        <details :open="open" @toggle="open = $el.open; remember($el.open)"
                 class="bg-section rounded-2xl border border-teal-100 shadow-card">
            <summary class="flex min-h-control cursor-pointer list-none items-center gap-2 rounded-2xl px-5 py-3 pr-32 font-display text-small font-semibold text-teal-900 sm:pr-48 [&::-webkit-details-marker]:hidden">
                <svg class="size-4 shrink-0 transition-transform duration-200 ease-soft" :class="open && 'rotate-90'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                </svg>
                <span>Panduan: {{ $guide['title'] }}</span>
                <span class="sr-only" x-text="open ? '(terbuka, klik untuk menutup)' : '(tertutup, klik untuk membuka)'"></span>
            </summary>

            <div class="grid gap-6 px-5 pb-5 md:grid-cols-2">
                <div>
                    <h2 class="text-caption font-semibold uppercase tracking-wide text-teal-900">Halaman ini untuk apa</h2>
                    <p class="mt-1 text-small text-slate-700">{{ \App\Support\PageGuides::format($guide['purpose']) }}</p>

                    @if (! empty($guide['steps']))
                        <h2 class="mt-4 text-caption font-semibold uppercase tracking-wide text-teal-900">Langkah</h2>
                        <ol class="mt-1 list-decimal space-y-1 pl-5 text-small text-slate-700 marker:font-semibold marker:text-teal-800">
                            @foreach ($guide['steps'] as $step)
                                <li>{{ \App\Support\PageGuides::format($step) }}</li>
                            @endforeach
                        </ol>
                    @endif
                </div>

                <div>
                    @if (! empty($guide['notes']))
                        <h2 class="text-caption font-semibold uppercase tracking-wide text-teal-900">Perlu diketahui</h2>
                        <ul class="mt-1 space-y-1.5 text-small text-slate-700">
                            @foreach ($guide['notes'] as $note)
                                <li class="flex gap-2">
                                    <span class="mt-0.5 font-semibold text-amber-800" aria-hidden="true">!</span>
                                    <span>{{ \App\Support\PageGuides::format($note) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($nextUrl)
                        <a href="{{ $nextUrl }}" wire:navigate
                           class="mt-4 inline-flex min-h-nav-item items-center gap-1.5 rounded-sm text-small font-semibold text-teal-800 underline-offset-4 hover:underline">
                            Berikutnya: {{ $next[1] }}
                            <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </div>
            </div>
        </details>

        @if ($tour !== [])
            <button type="button" data-tour-start
                    aria-label="Mulai tur interaktif halaman {{ $guide['title'] }}"
                    class="absolute right-2 top-1.5 inline-flex min-h-nav-item items-center gap-1.5 rounded-full bg-white px-4 text-small font-semibold text-teal-800 shadow-card ring-1 ring-teal-200 transition-transform duration-200 ease-soft hover:bg-teal-50 active:scale-[0.97]">
                <span aria-hidden="true">▶&#xFE0E;</span>
                <span class="sm:hidden">Tur</span>
                <span class="hidden sm:inline">Tur interaktif</span>
            </button>
            <script type="application/json" data-page-tour>@json($tour)</script>
        @endif
    </div>
@endif
