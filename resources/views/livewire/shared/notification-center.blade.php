<div>
    <x-page-header title="Pusat Notifikasi"
                   subtitle="Pemberitahuan pendataan CSSD dan kesiapan distribusi alat steril.">
        <x-slot:actions>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="btn-secondary">
                    Tandai Semua Dibaca ({{ $unreadCount }})
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card divide-y divide-slate-200">
        @forelse ($notifications as $notification)
            @php($data = $notification->data)
            <div wire:key="notif-{{ $notification->id }}"
                 @class([
                     'flex flex-wrap items-start justify-between gap-4 p-5',
                     'bg-teal-50/40' => $notification->unread(),
                 ])>
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        @if ($notification->unread())
                            <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                        @endif
                        <span class="text-sm font-semibold text-slate-900">{{ $data['title'] ?? 'Notifikasi' }}</span>
                        <span class="text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-sm text-slate-600">{{ $data['message'] ?? '' }}</p>
                </div>

                <div class="flex items-center gap-2">
                    @if (! empty($data['url']))
                        <a href="{{ $data['url'] }}" wire:navigate class="btn-secondary">Buka</a>
                    @endif
                    @if ($notification->unread())
                        <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                class="text-xs font-medium text-teal-700 hover:underline">
                            Tandai dibaca
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-6">
                <x-empty-state title="Belum ada notifikasi"
                               description="Notifikasi terkait order dan distribusi alat akan muncul di sini." />
            </div>
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="mt-4">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
