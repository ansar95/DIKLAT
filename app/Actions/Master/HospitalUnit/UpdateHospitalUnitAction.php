<?php

namespace App\Actions\Master\HospitalUnit;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\HospitalUnitService;

class UpdateHospitalUnitAction extends BaseAction
{
    public function __construct(
        protected HospitalUnitService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

