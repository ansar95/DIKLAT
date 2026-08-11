<?php



namespace App\Policies;



use App\Models\Application;

use App\Models\User;

use App\Policies\Concerns\BasePolicy;

use App\Support\Enums\ApplicationStatus;

use Illuminate\Database\Eloquent\Model;



class TariffDeterminationPolicy extends BasePolicy

{

    public function viewAny(User $user): bool

    {

        return $user->hasEffectivePermission('tariff.view');

    }



    public function view(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('tariff.view')

            && $model instanceof Application

            && in_array($model->status, ApplicationStatus::tariffMenuStatuses(), true);

    }



    public function determine(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('tariff.set')

            && $model instanceof Application

            && $model->status === ApplicationStatus::AwaitingTariff

            && ! $model->invoice;

    }

}


