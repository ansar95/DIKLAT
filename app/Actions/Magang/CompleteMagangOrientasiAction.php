<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangOrientasiService;

class CompleteMagangOrientasiAction extends BaseAction
{
    public function __construct(
        protected MagangOrientasiService $service,
    ) {}

    /**
     * Argumen: string $orientasiId.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->complete((string) ($arguments[0] ?? ''));
    }
}
