<?php

namespace App\Events\Application;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;

class ApplicationCreated extends BaseEvent
{
    public function __construct(
        public Application $application,
    ) {}
}
