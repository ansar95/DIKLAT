<?php

namespace App\Policies;

use App\Models\Magang\MagangSuratSelesai;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Surat Keterangan Selesai Magang. Unduhan juga diizinkan untuk akun portal pemilik permohonan
 * setelah surat terbit; verifikasi publik tidak melalui policy (route tanpa login).
 */
class MagangSuratSelesaiPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_surat_selesai.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangSuratSelesai && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('magang_surat_selesai.create');
    }

    public function issue(User $user): bool
    {
        return $user->hasEffectivePermission('magang_surat_selesai.issue');
    }

    public function reissue(User $user, ?MagangSuratSelesai $surat = null): bool
    {
        return ($surat === null || $surat->isIssued())
            && $user->hasEffectivePermission('magang_surat_selesai.reissue');
    }

    public function cancel(User $user, ?MagangSuratSelesai $surat = null): bool
    {
        return ($surat === null || ! $surat->isCancelled())
            && $user->hasEffectivePermission('magang_surat_selesai.cancel');
    }

    public function download(User $user, MagangSuratSelesai $surat): bool
    {
        if ($user->hasEffectivePermission('magang_surat_selesai.download')) {
            return $surat->hasPdf();
        }

        $surat->loadMissing('peserta.suratMasuk');

        return $surat->isIssued()
            && $surat->peserta?->suratMasuk?->isOwnedBy($user) === true
            && $user->hasEffectivePermission('magang_portal.view');
    }

    /**
     * Melihat log verifikasi publik surat.
     */
    public function viewVerifications(User $user): bool
    {
        return $user->hasEffectivePermission('magang_surat_selesai.verify');
    }
}
