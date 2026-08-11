<?php

namespace App\Contracts\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface UserRepositoryInterface extends RepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator;

    public function toggleActive(string $id): mixed;

    public function findForLogin(string $identifier): ?User;

    public function findDetailed(string $id): User;

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Model>
     */
    public function exportQuery(array $params = []): Collection;

    /**
     * @param  list<int>  $roleIds
     */
    public function syncRoles(User $user, array $roleIds): User;

    /**
     * @param  array<int, string>  $overrides  permission_id => allow|deny|inherit
     */
    public function syncPermissionOverrides(User $user, array $overrides): User;
}
