<?php

namespace App\Policies;

use App\Models\Magang\MagangSeminarJadwal;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Support\Enums\MagangSeminarJadwalStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal seminar magang dikelola DIKLAT. Status jadwal juga divalidasi ulang di service.
 */
class MagangSeminarJadwalPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_seminar.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangSeminarJadwal && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('magang_seminar.schedule');
    }

    public function update(User $user, Model $model): bool
    {
        return $model instanceof MagangSeminarJadwal
            && $model->isEditable()
            && $user->hasEffectivePermission('magang_seminar.schedule');
    }

    /**
     * Menerbitkan jadwal draft serta menambah, mengeluarkan, dan menjadwalkan ulang peserta.
     */
    public function schedule(User $user, ?MagangSeminarJadwal $jadwal = null): bool
    {
        return ($jadwal === null || $jadwal->isActive())
            && $user->hasEffectivePermission('magang_seminar.schedule');
    }

    public function attendance(User $user, MagangSeminarJadwal $jadwal): bool
    {
        return $jadwal->status === MagangSeminarJadwalStatus::Scheduled
            && $user->hasEffectivePermission('magang_seminar.attendance');
    }

    public function complete(User $user, MagangSeminarJadwal $jadwal): bool
    {
        return $jadwal->status === MagangSeminarJadwalStatus::Scheduled
            && $user->hasEffectivePermission('magang_seminar.complete');
    }

    public function cancel(User $user, MagangSeminarJadwal $jadwal): bool
    {
        return $jadwal->isActive() && $user->hasEffectivePermission('magang_seminar.cancel');
    }
}
