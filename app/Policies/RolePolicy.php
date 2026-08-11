<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class RolePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('roles.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('roles.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('roles.update')
            && $model instanceof Role
            && $model->name !== 'Super Admin';
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('roles.delete')
            && $model instanceof Role
            && $model->name !== 'Super Admin';
    }

    public function managePermissions(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('roles.manage_permissions')
            && $model instanceof Role
            && $model->name !== 'Super Admin';
    }
}
