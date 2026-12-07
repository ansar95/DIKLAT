<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPenempatanData;
use App\Services\Magang\MagangPenempatanService;

class BulkAssignMagangPenempatanAction extends BaseAction
{
    public function __construct(
        protected MagangPenempatanService $service,
    ) {}

    /**
     * Argumen: list<string> $pesertaIds, MagangPenempatanData $data.
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangPenempatanData $data */
        $data = $arguments[1];

        return $this->service->bulkAssign((array) ($arguments[0] ?? []), $data);
    }
}
