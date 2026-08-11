<?php

namespace App\Observers;

use App\Models\Applicant;
use App\Observers\Concerns\BaseObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ApplicantObserver extends BaseObserver
{
    public function deleting(Model $model): void
    {
        // Soft delete keeps photo for restore capability.
    }

    public function forceDeleted(Model $model): void
    {
        if (! $model instanceof Applicant) {
            return;
        }

        if ($model->photo_path && Storage::disk('public')->exists($model->photo_path)) {
            Storage::disk('public')->delete($model->photo_path);
        }
    }
}
