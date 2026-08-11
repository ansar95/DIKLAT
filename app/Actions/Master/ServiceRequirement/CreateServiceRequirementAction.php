<?php

namespace App\Actions\Master\ServiceRequirement;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ServiceRequirementService;

class CreateServiceRequirementAction extends BaseAction
{
    public function __construct(
        protected ServiceRequirementService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

