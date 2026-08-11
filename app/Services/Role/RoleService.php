<?php

namespace App\Services\Role;

use App\DTOs\Role\RoleData;
use App\Models\Role;
use App\Repositories\RoleRepository;
use App\Services\Concerns\MasterService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RoleService extends MasterService
{
    public function __construct(
        RoleRepository $repository,
    ) {
        parent::__construct($repository);
    }

    public function list(array $params = []): LengthAwarePaginator
    {
        $params['with'] = ['permissions'];

        return parent::list($params);
    }

    public function find(string $id): Model
    {
        return $this->repository->findDetailed($id);
    }

    public function createFromDto(RoleData $data): Role
    {
        return DB::transaction(function () use ($data) {
            /** @var Role $role */
            $role = $this->repository->create($data->toArray());

            return $role->fresh(['permissions']);
        });
    }

    public function updateFromDto(string $id, RoleData $data): Role
    {
        return DB::transaction(function () use ($id, $data) {
            /** @var Role $role */
            $role = $this->repository->update($id, $data->toArray());

            return $role->fresh(['permissions']);
        });
    }

    /**
     * @param  list<int|string>  $permissionIds
     */
    public function syncPermissions(string $id, array $permissionIds): Role
    {
        return DB::transaction(function () use ($id, $permissionIds) {
            /** @var Role $role */
            $role = $this->repository->findOrFail($id);

            return $this->repository->syncPermissions($role, $permissionIds);
        });
    }
}
