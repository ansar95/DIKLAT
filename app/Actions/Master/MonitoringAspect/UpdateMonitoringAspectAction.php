<?php

namespace App\Actions\Master\MonitoringAspect;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\MonitoringAspectService;

class UpdateMonitoringAspectAction extends BaseAction
{
    public function __construct(
        protected MonitoringAspectService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;

        return $this->service->update($id, $data);
    }
}
