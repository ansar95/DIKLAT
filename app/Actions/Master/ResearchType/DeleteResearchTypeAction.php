<?php

namespace App\Actions\Master\ResearchType;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ResearchTypeService;

class DeleteResearchTypeAction extends BaseAction
{
    public function __construct(
        protected ResearchTypeService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->delete($id);
    }
}

