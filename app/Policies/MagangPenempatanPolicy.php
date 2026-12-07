<?php

namespace App\Policies;

use App\Models\Magang\MagangPenempatan;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Penempatan periode magang dikelola DIKLAT. Status periode juga divalidasi ulang di service.
 */
class MagangPenempatanPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_placement.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangPenempatan && $this->viewAny($user);
    }

    /**
     * Membuat periode serta mengatur masa magang peserta.
     */
    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('magang_placement.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $model instanceof MagangPenempatan
            && $model->isEditable()
            && $user->hasEffectivePermission('magang_placement.edit');
    }

    public function cancel(User $user, MagangPenempatan $penempatan): bool
    {
        return $penempatan->isCancellable() && $user->hasEffectivePermission('magang_placement.cancel');
    }

    public function bulkAssign(User $user): bool
    {
        return $user->hasEffectivePermission('magang_placement.bulk_assign');
    }
}
