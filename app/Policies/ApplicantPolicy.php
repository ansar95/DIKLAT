<?php



namespace App\Policies;



use App\Models\Applicant;

use App\Models\User;

use App\Policies\Concerns\BasePolicy;

use Illuminate\Database\Eloquent\Model;



class ApplicantPolicy extends BasePolicy

{

    public function viewAny(User $user): bool

    {

        return $user->hasEffectivePermission('applicants.view');

    }



    public function view(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('applicants.view')

            && $model instanceof Applicant;

    }



    public function create(User $user): bool

    {

        return $user->hasEffectivePermission('applicants.create');

    }



    public function update(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('applicants.update')

            && $model instanceof Applicant;

    }



    public function delete(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('applicants.delete')

            && $model instanceof Applicant;

    }



    public function export(User $user): bool

    {

        return $user->hasEffectivePermission('applicants.export');

    }



    public function restore(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('applicants.update')

            && $model instanceof Applicant;

    }



    public function forceDelete(User $user, Model $model): bool

    {

        return $user->hasEffectivePermission('applicants.delete')

            && $model instanceof Applicant;

    }

}


