<?php

namespace App\Actions\Master\EducationLevel;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\EducationLevelService;

class CreateEducationLevelAction extends BaseAction
{
    public function __construct(
        protected EducationLevelService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

