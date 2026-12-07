<?php

namespace App\Policies;

use App\Models\Magang\MagangTagihan;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Database\Eloquent\Model;

class MagangTagihanPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('magang_tariff.view')
            || $user->hasEffectivePermission('magang_payment.view');
    }

    /**
     * Petugas tarif/pembayaran, atau akun portal pemilik permohonan.
     */
    public function view(User $user, Model $model): bool
    {
        if (! $model instanceof MagangTagihan) {
            return false;
        }

        return $this->viewAny($user) || $this->owns($user, $model);
    }

    public function viewTariff(User $user): bool
    {
        return $user->hasEffectivePermission('magang_tariff.view');
    }

    public function determine(User $user): bool
    {
        return $user->hasEffectivePermission('magang_tariff.create');
    }

    public function override(User $user): bool
    {
        return $user->hasEffectivePermission('magang_tariff.override');
    }

    public function cancel(User $user, MagangTagihan $tagihan): bool
    {
        return $tagihan->isCancellable() && $user->hasEffectivePermission('magang_tariff.edit');
    }

    public function viewPayments(User $user): bool
    {
        return $user->hasEffectivePermission('magang_payment.view');
    }

    public function verifyPayment(User $user, MagangTagihan $tagihan): bool
    {
        return $tagihan->status === MagangTagihanStatus::AwaitingVerification
            && $user->hasEffectivePermission('magang_payment.verify');
    }

    public function uploadPayment(User $user, MagangTagihan $tagihan): bool
    {
        return $tagihan->allowsUpload()
            && $user->hasEffectivePermission('magang_portal.pay')
            && $this->owns($user, $tagihan);
    }

    protected function owns(User $user, MagangTagihan $tagihan): bool
    {
        if (! $user->hasEffectivePermission('magang_portal.view')) {
            return false;
        }

        $tagihan->loadMissing('peserta.suratMasuk');

        return $tagihan->peserta?->suratMasuk?->isOwnedBy($user) === true;
    }
}
