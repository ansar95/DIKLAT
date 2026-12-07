<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangOrientasiService;

class AddMagangOrientasiPesertaAction extends BaseAction
{
    public function __construct(
        protected MagangOrientasiService $service,
    ) {}

    /**
     * Argumen: string $orientasiId, list<string> $pesertaIds.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->addParticipants((string) ($arguments[0] ?? ''), (array) ($arguments[1] ?? []));
    }
}
