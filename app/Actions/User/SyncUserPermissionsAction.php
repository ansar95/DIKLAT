<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\Services\User\UserService;

class SyncUserPermissionsAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $overrides] = [$arguments[0] ?? null, $arguments[1] ?? []];

        return $this->service->syncPermissionOverrides(
            (string) $id,
            is_array($overrides) ? $overrides : [],
        );
    }
}
