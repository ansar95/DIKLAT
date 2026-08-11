<?php

namespace App\Actions\Role;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Role\RoleData;
use App\Services\Role\RoleService;

class UpdateRoleAction extends BaseAction
{
    public function __construct(
        protected RoleService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$id, $data] = [$arguments[0] ?? null, $arguments[1] ?? []];
        $dto = $data instanceof RoleData ? $data : RoleData::fromArray($data);

        return $this->service->updateFromDto((string) $id, $dto);
    }
}
