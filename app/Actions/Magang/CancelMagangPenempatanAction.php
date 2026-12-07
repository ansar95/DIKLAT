<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangPenempatanService;

class CancelMagangPenempatanAction extends BaseAction
{
    public function __construct(
        protected MagangPenempatanService $service,
    ) {}

    /**
     * Argumen: string $penempatanId, string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->cancel((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''));
    }
}
