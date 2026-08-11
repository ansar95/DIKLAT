<?php

namespace App\Events\Approval;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;
use App\Models\ApplicationApproval;
use App\Models\IssuedLetter;

class ApplicationApproved extends BaseEvent
{
    public function __construct(
        public Application $application,
        public ApplicationApproval $approval,
        public ?IssuedLetter $letter = null,
    ) {}
}
