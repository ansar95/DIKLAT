<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangTariffDeterminationData;
use App\Services\Magang\MagangTariffService;

class DetermineMagangTariffAction extends BaseAction
{
    public function __construct(
        protected MagangTariffService $service,
    ) {}

    /**
     * Argumen: string $pesertaId, array $validated (tariff_id, override, amount, override_reason, notes).
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->determine(
            (string) ($arguments[0] ?? ''),
            MagangTariffDeterminationData::fromArray($arguments[1] ?? []),
        );
    }
}
