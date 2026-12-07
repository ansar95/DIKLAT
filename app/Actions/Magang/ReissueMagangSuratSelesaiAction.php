<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSuratSelesaiService;

class ReissueMagangSuratSelesaiAction extends BaseAction
{
    public function __construct(
        protected MagangSuratSelesaiService $service,
    ) {}

    /**
     * Argumen: string $uuid, string $signatoryId, string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->reissue((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''), (string) ($arguments[2] ?? ''));
    }
}
