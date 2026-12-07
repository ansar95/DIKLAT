<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSeminarJadwalService;

class CompleteMagangSeminarJadwalAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarJadwalService $service,
    ) {}

    /**
     * Argumen: string $jadwalId.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->complete((string) ($arguments[0] ?? ''));
    }
}
