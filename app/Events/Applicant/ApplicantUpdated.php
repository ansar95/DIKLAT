<?php

namespace App\Events\Applicant;

use App\Events\Concerns\BaseEvent;
use App\Models\Applicant;

class ApplicantUpdated extends BaseEvent
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function __construct(
        public Applicant $applicant,
        public array $before = [],
        public array $after = [],
    ) {}
}
