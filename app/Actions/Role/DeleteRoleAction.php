<?php

namespace App\Actions\Role;

use App\Actions\Concerns\BaseAction;
use App\Services\Role\RoleService;

class DeleteRoleAction extends BaseAction
{
    public function __construct(
        protected RoleService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->delete((string) ($arguments[0] ?? ''));
    }
}
