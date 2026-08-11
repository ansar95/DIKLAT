<?php



namespace App\Policies;



use App\Models\Invoice;

use App\Models\PaymentSubmission;

use App\Models\User;

use App\Policies\Concerns\BasePolicy;

use App\Support\Enums\ApplicationStatus;

use Illuminate\Database\Eloquent\Model;



class PaymentPolicy extends BasePolicy

{

    public function viewAny(User $user): bool

    {

        return $user->hasEffectivePermission('payments.view');

    }



    public function view(User $user, Model $model): bool

    {

        if (! $user->hasEffectivePermission('payments.view')) {

            return false;

        }



        if ($model instanceof Invoice) {

            return $model->allowsPaymentUpload()

                || $model->paymentSubmission !== null

                || in_array($model->application?->status, [

                    ApplicationStatus::AwaitingPayment,

                    ApplicationStatus::AwaitingPaymentVerification,

                ], true);

        }



        return $model instanceof PaymentSubmission;

    }



    public function upload(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('payments.view')

            && $model instanceof Invoice

            && $model->allowsPaymentUpload()

            && in_array($model->application?->status, [

                ApplicationStatus::AwaitingPayment,

                ApplicationStatus::AwaitingPaymentVerification,

            ], true);

    }



    public function deleteProof(User $user, Model $model): bool

    {

        if (! $model instanceof Invoice) {

            return false;

        }



        $submission = $model->paymentSubmission;



        return $this->upload($user, $model)

            && $submission

            && $submission->isEditable()

            && filled($submission->proof_path);

    }

}


