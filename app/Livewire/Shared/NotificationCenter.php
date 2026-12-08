<?php

namespace App\Livewire\Shared;

use Livewire\Component;
use Livewire\WithPagination;

class NotificationCenter extends Component
{
    use WithPagination;

    public function markAsRead(string $notificationId): void
    {
        $notification = auth()->user()->notifications()->whereKey($notificationId)->first();

        if ($notification && $notification->unread()) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
        session()->flash('status', 'Semua notifikasi ditandai telah dibaca.');
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.shared.notification-center', [
            'notifications' => $user->notifications()->latest()->paginate(15),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
