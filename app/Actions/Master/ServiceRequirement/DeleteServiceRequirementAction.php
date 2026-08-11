<?php

namespace App\Actions\Master\ServiceRequirement;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ServiceRequirementService;

class DeleteServiceRequirementAction extends BaseAction
{
    public function __construct(
        protected ServiceRequirementService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->delete($id);
    }
}

