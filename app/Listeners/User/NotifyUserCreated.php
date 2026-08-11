<?php

namespace App\Listeners\User;

use App\Events\User\UserCreated;
use App\Models\User;
use App\Notifications\User\UserCreatedNotification;
use App\Services\User\UserMailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserCreated implements ShouldQueue
{
    public function __construct(
        protected UserMailNotifier $mailNotifier,
    ) {}

    public function handle(UserCreated $event): void
    {
        $event->user->loadMissing('roles');

        $this->mailNotifier->sendUserCreated($event->user, $event->plainPassword);

        User::permission('users.view')
            ->where('id', '!=', $event->user->id)
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new UserCreatedNotification($event->user)));
    }
}
