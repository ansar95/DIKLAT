<?php

namespace App\Actions\Master\Tariff;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\TariffService;

class ToggleTariffActiveAction extends BaseAction
{
    public function __construct(
        protected TariffService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id] = $arguments;
        return $this->service->toggleActive($id);
    }
}

