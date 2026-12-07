<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangOrientasiService;

class CancelMagangOrientasiAction extends BaseAction
{
    public function __construct(
        protected MagangOrientasiService $service,
    ) {}

    /**
     * Argumen: string $orientasiId, string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->cancel((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''));
    }
}
