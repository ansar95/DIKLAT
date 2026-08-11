<?php

namespace App\Repositories;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Models\UserPermissionOverride;
use App\Repositories\Concerns\MasterRepository;
use App\Support\Enums\PermissionOverrideType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UserRepository extends MasterRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return [
            'name',
            'username',
            'email',
            'phone',
            'work_unit',
            'position',
        ];
    }

    protected function sortableColumns(): array
    {
        return [
            'name',
            'username',
            'email',
            'phone',
            'work_unit',
            'position',
            'is_active',
            'created_at',
            'updated_at',
        ];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['role_id'])) {
            $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('roles.id', $filters['role_id']));
        }
    }

    public function findForLogin(string $identifier): ?User
    {
        return User::findForLogin($identifier);
    }

    public function findDetailed(string $id): User
    {
        /** @var User */
        return $this->query()
            ->with(['roles', 'permissionOverrides.permission'])
            ->findOrFail($id);
    }

    public function exportQuery(array $params = []): Collection
    {
        $query = $this->query()->with(['roles']);

        $this->applySearch($query, $params['search'] ?? null);
        $this->applyStatusFilter($query, $params['status'] ?? null);
        $this->applyCustomFilters($query, $params['filters'] ?? []);
        $this->applySort(
            $query,
            $params['sort'] ?? 'created_at',
            $params['direction'] ?? 'desc',
        );

        return $query->get();
    }

    public function syncRoles(User $user, array $roleIds): User
    {
        $user->syncRoles($roleIds);

        return $user->load('roles');
    }

    public function syncPermissionOverrides(User $user, array $overrides): User
    {
        $user->permissionOverrides()->delete();

        foreach ($overrides as $permissionId => $type) {
            if ($type === 'inherit' || blank($type)) {
                continue;
            }

            UserPermissionOverride::query()->create([
                'user_id' => $user->id,
                'permission_id' => (int) $permissionId,
                'type' => $type === 'allow'
                    ? PermissionOverrideType::Allow
                    : PermissionOverrideType::Deny,
            ]);
        }

        return $user->load('permissionOverrides.permission');
    }
}
