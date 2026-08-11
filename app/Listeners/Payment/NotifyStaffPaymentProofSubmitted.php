<?php

namespace App\Listeners\Payment;

use App\Events\Payment\PaymentProofSubmitted;
use App\Models\User;
use App\Notifications\Payment\PaymentProofSubmittedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffPaymentProofSubmitted implements ShouldQueue
{
    public function handle(PaymentProofSubmitted $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(
                new PaymentProofSubmittedNotification($event->submission)
            ));
    }
}
