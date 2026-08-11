<?php

namespace App\Policies;

use App\Models\IssuedLetter;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use Illuminate\Database\Eloquent\Model;

class LetterPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('letters.download')
            || $user->hasEffectivePermission('approvals.view');
    }

    public function view(User $user, Model $model): bool
    {
        if (! $model instanceof IssuedLetter) {
            return false;
        }

        if (! $user->hasEffectivePermission('letters.download')
            && ! $user->hasEffectivePermission('approvals.view')) {
            return false;
        }

        if ($user->isPemohon()) {
            $model->loadMissing('application.applicant');

            return (bool) $model->application?->isOwnedBy($user);
        }

        return true;
    }

    public function download(User $user, IssuedLetter $letter): bool
    {
        $canDownload = $user->hasEffectivePermission('letters.download')
            || $user->hasEffectivePermission('approvals.view')
            || $user->hasEffectivePermission('reports.view');

        if (! $canDownload) {
            return false;
        }

        if ($user->isPemohon()) {
            if (! $user->hasEffectivePermission('letters.download')) {
                return false;
            }

            $letter->loadMissing('application.applicant');

            return (bool) $letter->application?->isOwnedBy($user);
        }

        return true;
    }
}
