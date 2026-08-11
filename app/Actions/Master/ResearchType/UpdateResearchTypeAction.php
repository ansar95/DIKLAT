<?php

namespace App\Actions\Master\ResearchType;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ResearchTypeService;

class UpdateResearchTypeAction extends BaseAction
{
    public function __construct(
        protected ResearchTypeService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

