<?php

namespace App\Listeners\Verification;

use App\Events\Verification\ApplicationRejectedAfterVerification;
use App\Models\User;
use App\Notifications\Verification\VerificationStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffApplicationRejected implements ShouldQueue
{
    public function handle(ApplicationRejectedAfterVerification $event): void
    {
        User::query()->limit(50)->get()->each(
            fn (User $user) => $user->notify(new VerificationStatusNotification(
                $event->application,
                'verification_rejected',
                'Permohonan ditolak',
                'Pengajuan '.$event->application->displayNumber().' ditolak pada verifikasi berkas.',
            ))
        );
    }
}
