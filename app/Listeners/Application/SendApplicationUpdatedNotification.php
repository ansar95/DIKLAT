<?php

namespace App\Listeners\Application;

use App\Events\Application\ApplicationUpdated;
use App\Models\User;
use App\Notifications\Application\ApplicationUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendApplicationUpdatedNotification implements ShouldQueue
{
    public function handle(ApplicationUpdated $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new ApplicationUpdatedNotification($event->application)));
    }
}
