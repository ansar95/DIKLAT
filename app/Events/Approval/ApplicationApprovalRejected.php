<?php

namespace App\Events\Approval;

use App\Events\Concerns\BaseEvent;
use App\Models\Application;
use App\Models\ApplicationApproval;

class ApplicationApprovalRejected extends BaseEvent
{
    public function __construct(
        public Application $application,
        public ApplicationApproval $approval,
    ) {}
}
