<?php

namespace App\Listeners\Verification;

use App\Events\Verification\ApplicationVerificationApproved;
use App\Models\User;
use App\Notifications\Verification\VerificationStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffVerificationApproved implements ShouldQueue
{
    public function handle(ApplicationVerificationApproved $event): void
    {
        User::query()->limit(50)->get()->each(
            fn (User $user) => $user->notify(new VerificationStatusNotification(
                $event->application,
                'verification_approved',
                'Verifikasi disetujui',
                'Pengajuan '.$event->application->displayNumber().' diteruskan ke penetapan tarif.',
            ))
        );
    }
}
