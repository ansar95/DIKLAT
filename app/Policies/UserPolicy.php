<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('users.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('users.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('users.update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('users.delete')
            && $model instanceof User
            && ! $model->isSuperAdmin();
    }

    public function resetPassword(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('users.reset_password')
            && $model instanceof User
            && ! $model->isSuperAdmin();
    }

    public function manageRoles(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('users.manage_roles')
            && $model instanceof User
            && ! $model->isSuperAdmin();
    }

    public function managePermissions(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('users.manage_permissions')
            && $model instanceof User;
    }
}
