<?php

namespace App\Listeners\User;

use App\Events\User\UserDeactivated;
use App\Models\User;
use App\Notifications\User\UserDeactivatedNotification;
use App\Services\User\UserMailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserDeactivated implements ShouldQueue
{
    public function __construct(
        protected UserMailNotifier $mailNotifier,
    ) {}

    public function handle(UserDeactivated $event): void
    {
        $this->mailNotifier->sendDeactivated($event->user);

        User::permission('users.view')
            ->where('id', '!=', $event->user->id)
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new UserDeactivatedNotification($event->user)));
    }
}
