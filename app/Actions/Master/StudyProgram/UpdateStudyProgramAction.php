<?php

namespace App\Actions\Master\StudyProgram;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\StudyProgramService;

class UpdateStudyProgramAction extends BaseAction
{
    public function __construct(
        protected StudyProgramService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

