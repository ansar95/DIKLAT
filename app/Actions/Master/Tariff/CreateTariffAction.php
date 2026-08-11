<?php

namespace App\Actions\Master\Tariff;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\TariffService;

class CreateTariffAction extends BaseAction
{
    public function __construct(
        protected TariffService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data] = $arguments;
        return $this->service->create($data);
    }
}

