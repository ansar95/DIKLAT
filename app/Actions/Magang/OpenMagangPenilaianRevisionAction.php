<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangPenilaianAkhirService;

class OpenMagangPenilaianRevisionAction extends BaseAction
{
    public function __construct(
        protected MagangPenilaianAkhirService $service,
    ) {}

    /**
     * Argumen: pesertaId, alasan revisi.
     */
    public function execute(mixed ...$arguments): mixed
    {
        [$pesertaId, $reason] = $arguments;

        return $this->service->openRevision($pesertaId, (string) $reason);
    }
}
