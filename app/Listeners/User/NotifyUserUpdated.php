<?php

namespace App\Listeners\User;

use App\Events\User\UserUpdated;
use App\Models\User;
use App\Notifications\User\UserUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserUpdated implements ShouldQueue
{
    public function handle(UserUpdated $event): void
    {
        User::permission('users.view')
            ->where('id', '!=', $event->user->id)
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new UserUpdatedNotification($event->user)));
    }
}
