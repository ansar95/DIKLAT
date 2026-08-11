<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksMasterDataPermissions
{
    protected function canViewMasterData(User $user): bool
    {
        return $user->hasEffectivePermission('master_data.view');
    }

    protected function canManageMasterData(User $user): bool
    {
        return $user->hasEffectivePermission('master_data.manage');
    }
}
