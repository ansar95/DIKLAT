<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangOrientasiService;

class RescheduleMagangOrientasiPesertaAction extends BaseAction
{
    public function __construct(
        protected MagangOrientasiService $service,
    ) {}

    /**
     * Argumen: string $keikutsertaanId, string $targetOrientasiId, ?string $reason.
     */
    public function execute(mixed ...$arguments): mixed
    {
        $reason = trim((string) ($arguments[2] ?? ''));

        return $this->service->reschedule((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''), $reason !== '' ? $reason : null);
    }
}
