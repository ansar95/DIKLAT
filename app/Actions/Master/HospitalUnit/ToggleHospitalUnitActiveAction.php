<?php

namespace App\Actions\Master\HospitalUnit;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\HospitalUnitService;

class ToggleHospitalUnitActiveAction extends BaseAction
{
    public function __construct(
        protected HospitalUnitService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

