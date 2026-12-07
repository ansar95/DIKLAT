<?php

namespace App\Policies;

use App\Models\ActivityCompletion;
use App\Models\Application;
use App\Models\User;
use App\Policies\Concerns\BasePolicy;
use App\Support\Enums\CompletionStatus;
use Illuminate\Database\Eloquent\Model;

class ActivityCompletionPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasEffectivePermission('completion.view');
    }

    public function view(User $user, Model $model): bool
    {
        if (! $model instanceof ActivityCompletion) {
            return false;
        }

        if ($user->hasEffectivePermission('completion.view')) {
            return true;
        }

        $model->loadMissing('application.applicant');

        return $user->hasEffectivePermission('completion.submit')
            && (bool) $model->application?->isOwnedBy($user);
    }

    /**
     * Pemohon pemilik permohonan mengisi/merevisi konfirmasi selesai kegiatan.
     */
    public function submit(User $user, Application $application): bool
    {
        return $user->hasEffectivePermission('completion.submit')
            && $application->isOwnedBy($user)
            && $application->canConfirmCompletion();
    }

    public function create(User $user): bool
    {
        return $user->hasEffectivePermission('completion.submit');
    }

    public function verify(User $user, ActivityCompletion $completion): bool
    {
        return $user->hasEffectivePermission('completion.verify')
            && $completion->status === CompletionStatus::AwaitingVerification;
    }

    public function approve(User $user, ActivityCompletion $completion): bool
    {
        return $user->hasEffectivePermission('completion.approve')
            && $completion->status === CompletionStatus::AwaitingVerification;
    }

    public function reject(User $user, ActivityCompletion $completion): bool
    {
        return $user->hasEffectivePermission('completion.reject')
            && $completion->status === CompletionStatus::AwaitingVerification;
    }
}
