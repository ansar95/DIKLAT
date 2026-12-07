<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSeminarJadwalService;

class CancelMagangSeminarJadwalAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarJadwalService $service,
    ) {}

    /**
     * Argumen: string $jadwalId, string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->cancel((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''));
    }
}
