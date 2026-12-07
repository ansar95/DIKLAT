<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangSeminarDecisionData;
use App\Services\Magang\MagangSeminarService;

class DecideMagangSeminarAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarService $service,
    ) {}

    /**
     * Argumen: string $pengajuanId, MagangSeminarDecisionData $data.
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangSeminarDecisionData $data */
        $data = $arguments[1];

        return $this->service->decide((string) ($arguments[0] ?? ''), $data);
    }
}
