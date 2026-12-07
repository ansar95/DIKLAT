<?php

namespace App\Actions\Master\ClinicalInstructor;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ClinicalInstructorService;

class CreateClinicalInstructorAction extends BaseAction
{
    public function __construct(
        protected ClinicalInstructorService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;

        return $this->service->create($data);
    }
}
