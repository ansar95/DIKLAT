<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSuratSelesaiService;

class CancelMagangSuratSelesaiAction extends BaseAction
{
    public function __construct(
        protected MagangSuratSelesaiService $service,
    ) {}

    /**
     * Argumen: string $uuid, string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->cancel((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''));
    }
}
