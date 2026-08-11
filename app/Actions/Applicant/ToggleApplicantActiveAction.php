<?php

namespace App\Actions\Applicant;

use App\Actions\Concerns\BaseAction;
use App\Services\Applicant\ApplicantService;

class ToggleApplicantActiveAction extends BaseAction
{
    public function __construct(
        protected ApplicantService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;

        return $this->service->toggleActive((string) $id);
    }
}
