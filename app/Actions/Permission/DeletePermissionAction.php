<?php

namespace App\Actions\Permission;

use App\Actions\Concerns\BaseAction;
use App\Services\Permission\PermissionService;

class DeletePermissionAction extends BaseAction
{
    public function __construct(
        protected PermissionService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->delete((string) ($arguments[0] ?? ''));
    }
}
