<?php

namespace App\Actions\Master\StudyProgram;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\StudyProgramService;

class ToggleStudyProgramActiveAction extends BaseAction
{
    public function __construct(
        protected StudyProgramService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

