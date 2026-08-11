<?php

namespace App\Actions\Master\ResearchType;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ResearchTypeService;

class CreateResearchTypeAction extends BaseAction
{
    public function __construct(
        protected ResearchTypeService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

