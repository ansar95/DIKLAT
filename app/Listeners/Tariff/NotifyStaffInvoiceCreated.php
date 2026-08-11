<?php

namespace App\Listeners\Tariff;

use App\Events\Tariff\InvoiceCreated;
use App\Models\User;
use App\Notifications\Tariff\InvoiceIssuedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffInvoiceCreated implements ShouldQueue
{
    public function handle(InvoiceCreated $event): void
    {
        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(new InvoiceIssuedNotification(
                $event->application,
                $event->invoice,
            )));
    }
}
