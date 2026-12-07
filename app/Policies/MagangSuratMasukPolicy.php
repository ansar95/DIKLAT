<?php

namespace App\Policies;

use App\Models\Magang\MagangSuratMasuk;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class MagangSuratMasukPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangSuratMasuk
            && ($user->hasEffectivePermission('magang.view') || $user->hasEffectivePermission('magang_verification.view'));
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('magang.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $model instanceof MagangSuratMasuk && $user->hasEffectivePermission('magang.update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $model instanceof MagangSuratMasuk && $user->hasEffectivePermission('magang.delete');
    }

    public function managePortalAccount(User $user, MagangSuratMasuk $suratMasuk): bool
    {
        return $user->hasEffectivePermission('magang.update');
    }

    /**
     * Portal permohonan: hanya akun portal yang terhubung ke surat masuk ini.
     */
    public function viewPortal(User $user, MagangSuratMasuk $suratMasuk): bool
    {
        return $suratMasuk->isOwnedBy($user) && $user->hasEffectivePermission('magang_portal.view');
    }

    public function accessPortal(User $user): bool
    {
        return $user->hasEffectivePermission('magang_portal.view');
    }
}
