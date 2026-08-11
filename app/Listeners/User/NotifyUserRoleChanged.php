<?php

namespace App\Listeners\User;

use App\Events\User\UserRoleChanged;
use App\Models\User;
use App\Notifications\User\UserRoleChangedNotification;
use App\Services\User\UserMailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserRoleChanged implements ShouldQueue
{
    public function __construct(
        protected UserMailNotifier $mailNotifier,
    ) {}

    public function handle(UserRoleChanged $event): void
    {
        $event->user->loadMissing('roles');

        $notes = 'Peran sebelumnya: '.implode(', ', $event->previousRoles ?: ['-'])
            .'. Peran saat ini: '.implode(', ', $event->currentRoles ?: ['-']).'.';

        $this->mailNotifier->sendRoleChanged($event->user, $notes);

        User::permission('users.view')
            ->where('id', '!=', $event->user->id)
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new UserRoleChangedNotification($event->user)));
    }
}
