<?php

namespace App\Actions\Master\MonitoringAspect;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\MonitoringAspectService;

class ToggleMonitoringAspectActiveAction extends BaseAction
{
    public function __construct(
        protected MonitoringAspectService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;

        return $this->service->toggleActive($id);
    }
}
