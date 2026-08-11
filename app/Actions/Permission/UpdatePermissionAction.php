<?php

namespace App\Actions\Permission;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Permission\PermissionData;
use App\Services\Permission\PermissionService;

class UpdatePermissionAction extends BaseAction
{
    public function __construct(
        protected PermissionService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = [$arguments[0] ?? null, $arguments[1] ?? []];
        $dto = $data instanceof PermissionData ? $data : PermissionData::fromArray($data);

        return $this->service->updateFromDto((string) $id, $dto);
    }
}
