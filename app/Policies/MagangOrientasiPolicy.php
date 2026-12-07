<?php

namespace App\Policies;

use App\Models\Magang\MagangOrientasi;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Support\Enums\MagangOrientasiStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal orientasi magang dikelola DIKLAT. Status jadwal juga divalidasi ulang di service.
 */
class MagangOrientasiPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_orientation.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangOrientasi && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('magang_orientation.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $model instanceof MagangOrientasi
            && $model->isEditable()
            && $user->hasEffectivePermission('magang_orientation.edit');
    }

    /**
     * Menerbitkan jadwal draft serta menambah, mengeluarkan, dan menjadwalkan ulang peserta.
     */
    public function schedule(User $user, ?MagangOrientasi $orientasi = null): bool
    {
        return ($orientasi === null || $orientasi->isActive())
            && $user->hasEffectivePermission('magang_orientation.schedule');
    }

    public function attendance(User $user, MagangOrientasi $orientasi): bool
    {
        return $orientasi->status === MagangOrientasiStatus::Scheduled
            && $user->hasEffectivePermission('magang_orientation.attendance');
    }

    public function complete(User $user, MagangOrientasi $orientasi): bool
    {
        return $orientasi->status === MagangOrientasiStatus::Scheduled
            && $user->hasEffectivePermission('magang_orientation.complete');
    }

    public function cancel(User $user, MagangOrientasi $orientasi): bool
    {
        return $orientasi->isActive() && $user->hasEffectivePermission('magang_orientation.cancel');
    }
}
