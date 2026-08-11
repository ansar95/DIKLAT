<?php

namespace App\Repositories;

use App\Contracts\Repositories\RoleRepositoryInterface;
use App\Models\Role;
use App\Repositories\Concerns\MasterRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RoleRepository extends MasterRepository implements RoleRepositoryInterface
{
    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return [
            'name',
            'label',
            'description',
        ];
    }

    protected function sortableColumns(): array
    {
        return [
            'name',
            'label',
            'is_active',
            'created_at',
            'updated_at',
        ];
    }

    public function findDetailed(string $id): Role
    {
        /** @var Role */
        return $this->query()
            ->with(['permissions'])
            ->findOrFail($id);
    }

    public function syncPermissions(Role $role, array $permissionIds): Role
    {
        $role->syncPermissions($permissionIds);

        return $role->load('permissions');
    }

    public function allActive(): Collection
    {
        return $this->query()->active()->orderBy('name')->get();
    }
}
