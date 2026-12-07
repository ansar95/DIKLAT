<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPemantauanEntryData;
use App\Services\Magang\MagangPemantauanService;

class SaveMagangPemantauanEntryAction extends BaseAction
{
    public function __construct(
        protected MagangPemantauanService $service,
    ) {}

    /**
     * Argumen: penempatanId, array data (sudah tervalidasi), entryId|null, complete (bool).
     */
    public function execute(mixed ...$arguments): mixed
    {
        [$penempatanId, $data] = $arguments;
        $entryId = $arguments[2] ?? null;
        $complete = (bool) ($arguments[3] ?? false);

        return $this->service->saveEntry($penempatanId, MagangPemantauanEntryData::fromArray($data), $entryId, $complete);
    }
}
