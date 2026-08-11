<?php

namespace App\Actions\Master\EducationLevel;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\EducationLevelService;

class ToggleEducationLevelActiveAction extends BaseAction
{
    public function __construct(
        protected EducationLevelService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

