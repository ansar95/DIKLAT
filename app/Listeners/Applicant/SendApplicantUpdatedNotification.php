<?php

namespace App\Listeners\Applicant;

use App\Events\Applicant\ApplicantUpdated;
use App\Models\User;
use App\Notifications\Applicant\ApplicantUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendApplicantUpdatedNotification implements ShouldQueue
{
    public function handle(ApplicantUpdated $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new ApplicantUpdatedNotification($event->applicant)));
    }
}
