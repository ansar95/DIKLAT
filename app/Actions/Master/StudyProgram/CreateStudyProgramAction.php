<?php

namespace App\Actions\Master\StudyProgram;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\StudyProgramService;

class CreateStudyProgramAction extends BaseAction
{
    public function __construct(
        protected StudyProgramService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

