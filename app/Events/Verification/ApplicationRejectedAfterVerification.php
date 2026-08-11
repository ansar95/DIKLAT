<?php

namespace App\Events\Verification;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;

class ApplicationRejectedAfterVerification extends BaseEvent
{
    public function __construct(
        public Application $application,
    ) {}
}
