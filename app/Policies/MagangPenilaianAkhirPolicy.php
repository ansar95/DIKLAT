<?php

namespace App\Policies;

use App\Models\Magang\MagangPeserta;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * Akses Penilaian Akhir per peserta. Dipanggil dengan kelas penilaian + peserta, contoh:
 * can('finalize', [MagangPenilaianAkhir::class, $peserta]). Kesiapan dan status final divalidasi ulang di service.
 */
class MagangPenilaianAkhirPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_assessment.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangPeserta && $this->viewAny($user);
    }

    /**
     * Membuat penilaian baru atau mengubah draft. Membutuhkan relasi penilaianAkhir.
     */
    public function draft(User $user, MagangPeserta $peserta): bool
    {
        $penilaian = $peserta->penilaianAkhir;

        if ($penilaian?->isFinal()) {
            return false;
        }

        return $user->hasEffectivePermission($penilaian ? 'magang_assessment.edit' : 'magang_assessment.create');
    }

    public function finalize(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->penilaianAkhir?->isFinal() !== true
            && $user->hasEffectivePermission('magang_assessment.finalize');
    }

    public function revise(User $user, MagangPeserta $peserta): bool
    {
        return $peserta->penilaianAkhir?->isFinal() === true
            && $user->hasEffectivePermission('magang_assessment.revision');
    }
}
