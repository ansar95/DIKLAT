<?php

namespace App\Listeners\Verification;

use App\Events\Verification\ApplicationRevisionRequested;
use App\Models\User;
use App\Notifications\Verification\VerificationStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffRevisionRequested implements ShouldQueue
{
    public function handle(ApplicationRevisionRequested $event): void
    {
        User::query()->limit(50)->get()->each(
            fn (User $user) => $user->notify(new VerificationStatusNotification(
                $event->application,
                'verification_revision',
                'Permohonan perlu revisi',
                'Pengajuan '.$event->application->displayNumber().' memerlukan revisi dokumen.',
            ))
        );
    }
}
