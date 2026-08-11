<?php

namespace App\Listeners\Applicant;

use App\Events\Applicant\ApplicantCreated;
use App\Models\User;
use App\Notifications\Applicant\ApplicantCreatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendApplicantCreatedNotification implements ShouldQueue
{
    public function handle(ApplicantCreated $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new ApplicantCreatedNotification($event->applicant)));
    }
}
