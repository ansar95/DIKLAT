<?php

namespace App\Listeners\Application;

use App\Events\Application\ApplicationSubmitted;
use App\Models\User;
use App\Notifications\Application\ApplicationSubmittedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendApplicationSubmittedNotification implements ShouldQueue
{
    public function handle(ApplicationSubmitted $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new ApplicationSubmittedNotification($event->application)));
    }
}
