<?php



namespace App\Policies;



use App\Models\Application;

use App\Models\User;

use App\Policies\Concerns\BasePolicy;

use App\Support\Enums\ApplicationStatus;

use Illuminate\Database\Eloquent\Model;



class ApprovalPolicy extends BasePolicy

{

    public function viewAny(User $user): bool

    {

        return $user->hasEffectivePermission('approvals.view');

    }



    public function view(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('approvals.view')

            && $model instanceof Application;

    }



    public function decide(User $user, Model $model): bool

    {

        return ($user->hasEffectivePermission('approvals.approve')

            || $user->hasEffectivePermission('approvals.reject')

            || $user->hasEffectivePermission('approvals.return'))

            && $model instanceof Application

            && $model->status === ApplicationStatus::AwaitingApproval

            && ! $model->issuedLetter;

    }

}


