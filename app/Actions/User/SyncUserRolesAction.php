<?php

namespace App\Actions\User;

use App\Actions\Concerns\BaseAction;
use App\Services\User\UserService;

class SyncUserRolesAction extends BaseAction
{
    public function __construct(
        protected UserService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $roleIds] = [$arguments[0] ?? null, $arguments[1] ?? []];

        return $this->service->syncRoles((string) $id, is_array($roleIds) ? $roleIds : []);
    }
}
