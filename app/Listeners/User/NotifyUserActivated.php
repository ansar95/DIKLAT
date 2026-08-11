<?php

namespace App\Listeners\User;

use App\Events\User\UserActivated;
use App\Models\User;
use App\Notifications\User\UserActivatedNotification;
use App\Services\User\UserMailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserActivated implements ShouldQueue
{
    public function __construct(
        protected UserMailNotifier $mailNotifier,
    ) {}

    public function handle(UserActivated $event): void
    {
        $this->mailNotifier->sendActivated($event->user);

        User::permission('users.view')
            ->where('id', '!=', $event->user->id)
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new UserActivatedNotification($event->user)));
    }
}
