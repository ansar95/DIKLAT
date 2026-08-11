<?php



namespace App\Policies;



use App\Models\Application;

use App\Models\User;

use App\Policies\Concerns\BasePolicy;

use Illuminate\Database\Eloquent\Model;



class VerificationPolicy extends BasePolicy

{

    public function viewAny(User $user): bool

    {

        return $user->hasEffectivePermission('verification.view');

    }



    public function view(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('verification.view')

            && $model instanceof Application

            && $model->status?->isInVerificationQueue();

    }



    public function verify(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('verification.verify')

            && $model instanceof Application

            && in_array($model->status?->value, ['awaiting_verification', 'revision_required'], true);

    }



    public function replaceDocument(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('verification.request_revision')

            && $model instanceof Application;

    }

}


