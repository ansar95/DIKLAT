<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class PermissionPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('permissions.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('permissions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('permissions.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('permissions.update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('permissions.delete');
    }
}
