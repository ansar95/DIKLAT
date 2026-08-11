<?php

namespace App\Notifications\User;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class UserPasswordResetNotification extends Notification implements ShouldQueue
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
            'type' => 'user_password_reset',
            'title' => 'Password pengguna direset',
            'message' => 'Password '.$this->user->displayName().' telah direset.',
            'user_id' => $this->user->id,
            'user_name' => $this->user->displayName(),
        ];
    }
}
