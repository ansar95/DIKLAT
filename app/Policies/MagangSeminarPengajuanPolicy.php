<?php

namespace App\Policies;

use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Pilihan & pengajuan seminar: dicatat oleh akun portal pemilik permohonan (magang_portal.seminar)
 * atau petugas DIKLAT atas nama peserta (magang_seminar.create). Verifikasi hanya oleh petugas.
 */
class MagangSeminarPengajuanPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_seminar.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangSeminarPengajuan && $this->viewAny($user);
    }

    /**
     * Halaman pilihan/pengajuan seminar milik satu peserta.
     */
    public function choose(User $user, MagangPeserta $peserta): bool
    {
        return $this->isStaff($user) || $this->isPortalOwner($user, $peserta);
    }

    protected function isStaff(User $user): bool
    {
        return $user->hasEffectivePermission('magang_seminar.create');
    }

    protected function isPortalOwner(User $user, MagangPeserta $peserta): bool
    {
        $peserta->loadMissing('suratMasuk');

        return $peserta->suratMasuk?->isOwnedBy($user) === true
            && $user->hasEffectivePermission('magang_portal.seminar');
    }

    public function verify(User $user, ?MagangSeminarPengajuan $pengajuan = null): bool
    {
        return ($pengajuan === null || ($pengajuan->is_current && $pengajuan->status === MagangSeminarStatus::Submitted))
            && $user->hasEffectivePermission('magang_seminar.verify');
    }
}
