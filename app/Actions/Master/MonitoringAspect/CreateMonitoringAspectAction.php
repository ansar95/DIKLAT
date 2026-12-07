<?php

namespace App\Actions\Master\MonitoringAspect;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\MonitoringAspectService;

class CreateMonitoringAspectAction extends BaseAction
{
    public function __construct(
        protected MonitoringAspectService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;

        return $this->service->create($data);
    }
}
