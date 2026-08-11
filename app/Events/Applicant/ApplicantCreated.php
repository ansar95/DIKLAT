<?php

namespace App\Events\Applicant;

use App\Events\Concerns\BaseEvent;
use App\Models\Applicant;

class ApplicantCreated extends BaseEvent
{
    public function __construct(
        public Applicant $applicant,
    ) {}
}
