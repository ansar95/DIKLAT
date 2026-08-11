<?php

namespace App\Listeners\Application;

use App\Events\Application\ApplicationCreated;
use App\Models\User;
use App\Notifications\Application\ApplicationCreatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendApplicationCreatedNotification implements ShouldQueue
{
    public function handle(ApplicationCreated $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new ApplicationCreatedNotification($event->application)));
    }
}
