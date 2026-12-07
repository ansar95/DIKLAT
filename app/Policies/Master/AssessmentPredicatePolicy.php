<?php

namespace App\Policies\Master;

use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Policies\Concerns\ChecksMasterDataPermissions;
use Illuminate\Database\Eloquent\Model;

class AssessmentPredicatePolicy extends BasePolicy
{
    use ChecksMasterDataPermissions;

    public function viewAny(User $user): bool
    {
        return $this->canViewMasterData($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->canViewMasterData($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageMasterData($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->canManageMasterData($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->canManageMasterData($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->canManageMasterData($user);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->canManageMasterData($user);
    }
}
