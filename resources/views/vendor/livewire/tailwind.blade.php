@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-3">
            <div class="flex flex-1 justify-between gap-2 sm:hidden">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex min-h-11 items-center rounded-sm border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-500">
                        Sebelumnya
                    </span>
                @else
                    <button type="button"
                            wire:click="previousPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            class="btn-secondary">
                        Sebelumnya
                    </button>
                @endif

                @if ($paginator->hasMorePages())
                    <button type="button"
                            wire:click="nextPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            class="btn-secondary">
                        Berikutnya
                    </button>
                @else
                    <span class="inline-flex min-h-11 items-center rounded-sm border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-500">
                        Berikutnya
                    </span>
                @endif
            </div>

            <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                <p class="tabular-nums text-xs text-slate-600">
                    Menampilkan <span class="font-semibold text-slate-900">{{ $paginator->firstItem() }}</span>
                    sampai <span class="font-semibold text-slate-900">{{ $paginator->lastItem() }}</span>
                    dari <span class="font-semibold text-slate-900">{{ $paginator->total() }}</span> data
                </p>

                <div class="inline-flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya"
                              class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border border-slate-200 bg-slate-50 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </span>
                    @else
                        <button type="button"
                                wire:click="previousPage('{{ $paginator->getPageName() }}')"
                                x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                aria-label="Halaman sebelumnya"
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border border-slate-200 bg-white text-slate-900 transition-transform duration-150 ease-soft hover:-translate-y-0.5 hover:border-slate-300 hover:bg-teal-50 hover:shadow-card active:translate-y-0 active:scale-[0.96]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true"
                                  class="inline-flex min-h-11 min-w-9 items-center justify-center px-2 text-sm text-slate-500">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span aria-current="page"
                                              class="tabular-nums inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border border-teal-700 bg-teal-700 px-3 text-sm font-semibold text-white">
                                            {{ $page }}
                                        </span>
                                    @else
                                        <button type="button"
                                                wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                                x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                                aria-label="Ke halaman {{ $page }}"
                                                class="tabular-nums inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 transition-transform duration-150 ease-soft hover:-translate-y-0.5 hover:border-slate-300 hover:bg-teal-50 hover:shadow-card active:translate-y-0 active:scale-[0.96]">
                                            {{ $page }}
                                        </button>
                                    @endif
                                </span>
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <button type="button"
                                wire:click="nextPage('{{ $paginator->getPageName() }}')"
                                x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                aria-label="Halaman berikutnya"
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border border-slate-200 bg-white text-slate-900 transition-transform duration-150 ease-soft hover:-translate-y-0.5 hover:border-slate-300 hover:bg-teal-50 hover:shadow-card active:translate-y-0 active:scale-[0.96]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya"
                              class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-sm border border-slate-200 bg-slate-50 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5l7 7-7 7"/>
                            </svg>
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
