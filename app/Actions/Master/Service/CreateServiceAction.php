<?php

namespace App\Actions\Master\Service;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\ServiceService;

class CreateServiceAction extends BaseAction
{
    public function __construct(
        protected ServiceService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

