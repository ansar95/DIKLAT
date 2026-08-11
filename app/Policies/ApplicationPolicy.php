<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class ApplicationPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('applications.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('applications.view')
            && $model instanceof Application
            && $this->canAccessApplication($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('applications.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('applications.update')
            && $model instanceof Application
            && $model->isDraft()
            && $this->canAccessApplication($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('applications.delete')
            && $model instanceof Application
            && $model->isDraft()
            && $this->canAccessApplication($user, $model);
    }

    public function submit(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('applications.submit')
            && $model instanceof Application
            && $model->isDraft()
            && $this->canAccessApplication($user, $model);
    }

    public function restore(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('applications.update')
            && $model instanceof Application
            && $this->canAccessApplication($user, $model);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('applications.delete')
            && $model instanceof Application
            && $this->canAccessApplication($user, $model);
    }

    protected function canAccessApplication(User $user, Application $application): bool
    {
        if (! $user->isPemohon()) {
            return true;
        }

        return $application->isOwnedBy($user);
    }
}
