<?php



namespace App\Policies;



use App\Models\PaymentSubmission;

use App\Models\User;

use App\Policies\Concerns\BasePolicy;

use App\Support\Enums\PaymentSubmissionStatus;

use Illuminate\Database\Eloquent\Model;



class PaymentVerificationPolicy extends BasePolicy

{

    public function viewAny(User $user): bool

    {

        return $user->hasEffectivePermission('payment_verification.view');

    }



    public function view(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('payment_verification.view')

            && $model instanceof PaymentSubmission;

    }



    public function verify(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('payment_verification.approve')

            && $model instanceof PaymentSubmission

            && $model->status === PaymentSubmissionStatus::AwaitingVerification

            && filled($model->proof_path);

    }

}


