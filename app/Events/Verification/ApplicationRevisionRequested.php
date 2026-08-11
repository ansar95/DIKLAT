<?php

namespace App\Events\Verification;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;

class ApplicationRevisionRequested extends BaseEvent
{
    public function __construct(
        public Application $application,
    ) {}
}
