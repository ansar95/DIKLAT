<?php

namespace App\Actions\Role;

use App\Actions\Concerns\BaseAction;
use App\Services\Role\RoleService;

class SyncRolePermissionsAction extends BaseAction
{
    public function __construct(
        protected RoleService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $permissionIds] = [$arguments[0] ?? null, $arguments[1] ?? []];

        return $this->service->syncPermissions((string) $id, is_array($permissionIds) ? $permissionIds : []);
    }
}
