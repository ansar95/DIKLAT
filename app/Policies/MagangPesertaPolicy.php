<?php

namespace App\Policies;

use App\Models\Magang\MagangPeserta;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Support\Enums\MagangPesertaStatus;
use Illuminate\Database\Eloquent\Model;

class MagangPesertaPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangPeserta
            && ($user->hasEffectivePermission('magang.view') || $user->hasEffectivePermission('magang_verification.view'));
    }

    public function update(User $user, Model $model): bool
    {
        return $model instanceof MagangPeserta && $user->hasEffectivePermission('magang.update');
    }

    public function viewVerification(User $user): bool
    {
        return $user->hasEffectivePermission('magang_verification.view');
    }

    public function verify(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->status?->isVerifiable() === true
            && $user->hasEffectivePermission('magang_verification.verify');
    }

    public function approveRegistration(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->status?->isVerifiable() === true
            && $user->hasEffectivePermission('magang_verification.approve');
    }

    public function requestRevision(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->status?->isVerifiable() === true
            && $user->hasEffectivePermission('magang_verification.request_revision');
    }

    public function rejectRegistration(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->status?->isVerifiable() === true
            && $user->hasEffectivePermission('magang_verification.reject');
    }

    /**
     * Perbaikan pendaftaran diinput oleh petugas pendaftar (peserta tidak memiliki akun).
     */
    public function submitRevision(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->status === MagangPesertaStatus::RevisionRequired
            && $user->hasEffectivePermission('magang.update');
    }
}
