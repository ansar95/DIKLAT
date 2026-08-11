<?php

namespace App\Actions\Permission;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Permission\PermissionData;
use App\Services\Permission\PermissionService;

class CreatePermissionAction extends BaseAction
{
    public function __construct(
        protected PermissionService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        $data = $arguments[0] ?? [];
        $dto = $data instanceof PermissionData ? $data : PermissionData::fromArray($data);

        return $this->service->createFromDto($dto);
    }
}
