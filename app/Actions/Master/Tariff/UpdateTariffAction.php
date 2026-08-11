<?php

namespace App\Actions\Master\Tariff;

use App\Actions\Concerns\BaseAction;
use App\Services\Master\TariffService;

class UpdateTariffAction extends BaseAction
{
    public function __construct(
        protected TariffService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = $arguments;
        return $this->service->update($id, $data);
    }
}

