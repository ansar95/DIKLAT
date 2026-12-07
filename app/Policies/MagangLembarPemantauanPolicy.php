<?php

namespace App\Policies;

use App\Models\Magang\MagangPenempatan;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Services\Magang\MagangPemantauanService;
use Illuminate\Database\Eloquent\Model;

/**
 * Akses Lembar Pemantauan per periode penempatan. Dipanggil dengan kelas lembar + penempatan, contoh:
 * can('record', [MagangLembarPemantauan::class, $penempatan]). Status lembar/penempatan divalidasi ulang di service.
 */
class MagangLembarPemantauanPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_monitoring.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof MagangPenempatan
            && $this->viewAny($user)
            && $this->service()->canAccess($model, $user);
    }

    public function record(User $user, MagangPenempatan $penempatan): bool
    {
        return ! $penempatan->isCancelled()
            && $user->hasEffectivePermission('magang_monitoring.create')
            && $this->service()->canAccess($penempatan, $user);
    }

    public function edit(User $user, MagangPenempatan $penempatan): bool
    {
        return ! $penempatan->isCancelled()
            && $user->hasEffectivePermission('magang_monitoring.edit')
            && $this->service()->canAccess($penempatan, $user);
    }

    public function complete(User $user, MagangPenempatan $penempatan): bool
    {
        return ! $penempatan->isCancelled()
            && $user->hasEffectivePermission('magang_monitoring.complete')
            && $this->service()->canAccess($penempatan, $user);
    }

    protected function service(): MagangPemantauanService
    {
        return app(MagangPemantauanService::class);
    }
}
