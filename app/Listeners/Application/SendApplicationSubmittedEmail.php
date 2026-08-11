<?php

namespace App\Listeners\Application;

use App\Events\Application\ApplicationSubmitted;
use App\Services\Verification\ApplicationMailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendApplicationSubmittedEmail implements ShouldQueue
{
    public function __construct(
        protected ApplicationMailNotifier $mailNotifier,
    ) {}

    public function handle(ApplicationSubmitted $event): void
    {
        $this->mailNotifier->sendReceivedForVerification($event->application);
    }
}
