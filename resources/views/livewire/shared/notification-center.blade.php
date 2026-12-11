<div>
    <x-page-header title="Pusat Notifikasi"
                   subtitle="Pemberitahuan pendataan CSSD dan kesiapan distribusi alat steril">
        <x-slot:actions>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="btn-secondary"
                        wire:loading.attr="disabled" wire:target="markAllAsRead">
                    <span wire:loading.remove wire:target="markAllAsRead">Tandai Semua Dibaca ({{ $unreadCount }})</span>
                    <span wire:loading wire:target="markAllAsRead">Memproses...</span>
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card divide-y divide-border-hairline overflow-hidden">
        @forelse ($notifications as $notification)
            @php($data = $notification->data)
            <div wire:key="notif-{{ $notification->id }}"
                 @class([
                     'flex flex-wrap items-start justify-between gap-4 p-5',
                     'bg-brand-tint/50' => $notification->unread(),
                 ])>
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($notification->unread())
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-brand-tint px-2 py-0.5 text-xs font-medium text-brand-ink ring-1 ring-inset ring-teal-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-brand" aria-hidden="true"></span>
                                Baru
                            </span>
                        @endif
                        <span class="text-sm font-semibold text-ink-primary">{{ $data['title'] ?? 'Notifikasi' }}</span>
                        <span class="text-xs text-ink-muted">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-sm text-ink-secondary">{{ $data['message'] ?? '' }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if (! empty($data['url']))
                        <a href="{{ $data['url'] }}" wire:navigate class="btn-secondary">Buka Halaman</a>
                    @endif
                    @if ($notification->unread())
                        <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                wire:loading.attr="disabled"
                                wire:target="markAsRead('{{ $notification->id }}')"
                                class="btn-secondary">
                            Tandai Dibaca
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="px-5 py-10 text-center">
                <div class="text-sm font-medium text-ink-primary">Belum ada notifikasi</div>
                <p class="mx-auto mt-1 max-w-md text-sm text-ink-secondary">
                    Notifikasi terkait pendataan order dan distribusi alat akan muncul di sini.
                </p>
            </div>
        @endforelse

        @if ($notifications->hasPages())
            <div class="p-4">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
