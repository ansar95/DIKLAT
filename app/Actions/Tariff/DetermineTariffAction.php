<?php

namespace App\Actions\Tariff;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Tariff\TariffDeterminationData;
use App\Services\Tariff\TariffDeterminationService;

class DetermineTariffAction extends BaseAction
{
    public function __construct(
        protected TariffDeterminationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$applicationId, $data] = [$arguments[0] ?? '', $arguments[1] ?? []];

        $dto = $data instanceof TariffDeterminationData
            ? $data
            : TariffDeterminationData::fromArray(is_array($data) ? $data : []);

        return $this->service->determine((string) $applicationId, $dto);
    }
}
