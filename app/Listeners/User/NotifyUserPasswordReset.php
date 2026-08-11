<?php

namespace App\Listeners\User;

use App\Events\User\UserPasswordReset;
use App\Models\User;
use App\Notifications\User\UserPasswordResetNotification;
use App\Services\User\UserMailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyUserPasswordReset implements ShouldQueue
{
    public function __construct(
        protected UserMailNotifier $mailNotifier,
    ) {}

    public function handle(UserPasswordReset $event): void
    {
        $this->mailNotifier->sendPasswordReset($event->user, $event->plainPassword);

        User::permission('users.view')
            ->where('id', '!=', $event->user->id)
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new UserPasswordResetNotification($event->user)));
    }
}
