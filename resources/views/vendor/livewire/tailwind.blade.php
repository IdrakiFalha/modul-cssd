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
                    <span class="inline-flex min-h-11 items-center rounded-lg border border-border-hairline bg-surface-subtle px-4 py-2 text-sm font-medium text-ink-muted">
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
                    <span class="inline-flex min-h-11 items-center rounded-lg border border-border-hairline bg-surface-subtle px-4 py-2 text-sm font-medium text-ink-muted">
                        Berikutnya
                    </span>
                @endif
            </div>

            <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                <p class="stat-num text-xs text-ink-secondary">
                    Menampilkan <span class="font-semibold text-ink-primary">{{ $paginator->firstItem() }}</span>
                    sampai <span class="font-semibold text-ink-primary">{{ $paginator->lastItem() }}</span>
                    dari <span class="font-semibold text-ink-primary">{{ $paginator->total() }}</span> data
                </p>

                <div class="inline-flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya"
                              class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-hairline bg-surface-subtle text-ink-muted">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </span>
                    @else
                        <button type="button"
                                wire:click="previousPage('{{ $paginator->getPageName() }}')"
                                x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                aria-label="Halaman sebelumnya"
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-hairline bg-[#f6fbff] text-ink-primary transition-[background-color,border-color,transform,box-shadow] duration-150 hover:-translate-y-0.5 hover:border-border-control hover:bg-white hover:shadow-xs active:translate-y-0 active:scale-[0.96]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true"
                                  class="inline-flex min-h-11 min-w-9 items-center justify-center px-2 text-sm text-ink-muted">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span aria-current="page"
                                              class="stat-num inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-brand bg-brand px-3 text-sm font-semibold text-white">
                                            {{ $page }}
                                        </span>
                                    @else
                                        <button type="button"
                                                wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                                x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                                aria-label="Ke halaman {{ $page }}"
                                                class="stat-num inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-hairline bg-[#f6fbff] px-3 text-sm font-medium text-ink-primary transition-[background-color,border-color,transform,box-shadow] duration-150 hover:-translate-y-0.5 hover:border-border-control hover:bg-white hover:shadow-xs active:translate-y-0 active:scale-[0.96]">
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
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-hairline bg-[#f6fbff] text-ink-primary transition-[background-color,border-color,transform,box-shadow] duration-150 hover:-translate-y-0.5 hover:border-border-control hover:bg-white hover:shadow-xs active:translate-y-0 active:scale-[0.96]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya"
                              class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-hairline bg-surface-subtle text-ink-muted">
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
