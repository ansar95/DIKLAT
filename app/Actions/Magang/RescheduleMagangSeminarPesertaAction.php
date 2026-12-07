<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSeminarJadwalService;

class RescheduleMagangSeminarPesertaAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarJadwalService $service,
    ) {}

    /**
     * Argumen: string $keikutsertaanId, string $targetJadwalId, ?string $reason. Selalu membuat baris keikutsertaan baru.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->reschedule((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''), $arguments[2] ?? null);
    }
}
