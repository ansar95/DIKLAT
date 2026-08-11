<?php

namespace App\Actions\Master\EducationLevel;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\EducationLevelService;

class UpdateEducationLevelAction extends BaseAction
{
    public function __construct(
        protected EducationLevelService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

