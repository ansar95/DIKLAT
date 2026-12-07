<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPortalAccountData;
use App\Services\Magang\MagangPortalAccountService;

class SaveMagangPortalAccountAction extends BaseAction
{
    public function __construct(
        protected MagangPortalAccountService $service,
    ) {}

    /**
     * Argumen: string $suratMasukId, array $validated (name, email, phone).
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->link((string) ($arguments[0] ?? ''), MagangPortalAccountData::fromArray($arguments[1] ?? []));
    }
}
