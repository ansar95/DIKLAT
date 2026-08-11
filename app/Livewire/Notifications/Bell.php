<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use Livewire\Component;

class Bell extends Component
{
    public function markAsRead(string $id): void
    {
        $user = $this->user();
        $user?->notifications()->whereKey($id)->first()?->markAsRead();
    }

    public function markAllRead(): void
    {
        $this->user()?->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = $this->user();
        $notifications = $user
            ? $user->notifications()->latest()->limit(10)->get()
            : collect();

        return view('livewire.notifications.bell', [
            'notifications' => $notifications,
            'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
        ]);
    }

    protected function user(): ?User
    {
        if (auth()->check()) {
            return auth()->user();
        }

        return User::query()->first();
    }
}
