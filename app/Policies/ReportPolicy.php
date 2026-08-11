<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('reports.view');
    }

    public function export(User $user): bool
    {
        return $user->hasEffectivePermission('reports.export');
    }

    public function print(User $user): bool
    {
        return $user->hasEffectivePermission('reports.print');
    }
}
