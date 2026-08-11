<?php

namespace App\Notifications\User;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class UserDeactivatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $user,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'user_deactivated',
            'title' => 'Pengguna dinonaktifkan',
            'message' => 'Akun '.$this->user->displayName().' telah dinonaktifkan.',
            'user_id' => $this->user->id,
            'user_name' => $this->user->displayName(),
        ];
    }
}
