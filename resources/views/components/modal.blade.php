@props(['show', 'title', 'maxWidth' => 'max-w-lg'])

@php($titleId = 'modal-title-' . md5((string) $title))

@if ($show)
    <div x-data="{
            previousFocus: null,
            init() {
                this.previousFocus = document.activeElement;
                this.$nextTick(() => {
                    const first = this.focusables()[0];
                    (first || this.$refs.panel)?.focus();
                });
            },
            destroy() {
                this.previousFocus?.focus?.();
            },
            focusables() {
                return [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=-1])')];
            },
            handleTab(e) {
                const list = this.focusables();
                if (!list.length) return;
                const first = list[0];
                const last = list[list.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
         }"
         @keydown.escape.window="$dispatch('close-modal')"
         @keydown.tab="handleTab($event)"
         class="fixed inset-0 z-50 overflow-y-auto overscroll-contain"
         role="dialog"
         aria-modal="true"
         aria-labelledby="{{ $titleId }}">
        <div class="modal-backdrop-enter fixed inset-0 bg-[#001d3d]/50 backdrop-blur-[2px]" wire:click="$dispatch('close-modal')" aria-hidden="true"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div x-ref="panel" tabindex="-1"
                 class="modal-panel-enter relative w-full {{ $maxWidth }} rounded-2xl border border-border-hairline bg-surface-card shadow-2xl shadow-[#002855]/30 focus:outline-none">
                <div class="flex items-center justify-between gap-3 border-b border-border-hairline px-5 py-4">
                    <h2 id="{{ $titleId }}" class="text-base font-semibold text-ink-primary">{{ $title }}</h2>
                    <button type="button"
                            wire:click="$dispatch('close-modal')"
                            aria-label="Tutup dialog"
                            class="btn-icon group -mr-2">
                        <svg class="h-5 w-5 transition-transform duration-200 ease-[var(--ease-ui)] group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="px-5 py-4">{{ $slot }}</div>

                @if (isset($footer))
                    <div class="flex flex-wrap justify-end gap-2 rounded-b-2xl border-t border-border-hairline bg-surface-subtle px-5 py-3">
                        {{ $footer }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
