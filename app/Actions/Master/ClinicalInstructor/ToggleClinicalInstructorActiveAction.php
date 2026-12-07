<?php

namespace App\Actions\Master\ClinicalInstructor;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ClinicalInstructorService;

class ToggleClinicalInstructorActiveAction extends BaseAction
{
    public function __construct(
        protected ClinicalInstructorService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;

        return $this->service->toggleActive($id);
    }
}
