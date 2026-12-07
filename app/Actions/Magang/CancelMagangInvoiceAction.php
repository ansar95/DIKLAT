<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangTariffService;

class CancelMagangInvoiceAction extends BaseAction
{
    public function __construct(
        protected MagangTariffService $service,
    ) {}

    /**
     * Argumen: string $tagihanId, string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->cancel((string) ($arguments[0] ?? ''), trim((string) ($arguments[1] ?? '')));
    }
}
