<?php

namespace App\Contracts\Repositories;

use App\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface RoleRepositoryInterface extends RepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator;

    public function toggleActive(string $id): mixed;

    public function findDetailed(string $id): Role;

    /**
     * @param  list<int|string>  $permissionIds
     */
    public function syncPermissions(Role $role, array $permissionIds): Role;

    /**
     * @return Collection<int, Model>
     */
    public function allActive(): Collection;
}
