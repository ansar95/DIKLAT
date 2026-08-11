<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class LoginLogPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('login_logs.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasEffectivePermission('login_logs.view');
    }

    public function export(User $user): bool
    {
        return $user->hasEffectivePermission('login_logs.export');
    }
}
