<?php

namespace App\Observers;

use App\Models\ActivityCompletion;
use App\Models\ActivityCompletionDocument;
use App\Observers\Concerns\BaseObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ActivityCompletionObserver extends BaseObserver
{
    public function creating(Model $model): void
    {
        if ($model instanceof ActivityCompletion && ! $model->created_by && Auth::id()) {
            $model->created_by = Auth::id();
        }
    }

    public function forceDeleted(Model $model): void
    {
        if (! $model instanceof ActivityCompletion) {
            return;
        }

        $disk = Storage::disk(config('diklat.completion.disk', 'public'));

        $model->documents()->withTrashed()->get()->each(function (ActivityCompletionDocument $document) use ($disk): void {
            if ($document->file_path && $disk->exists($document->file_path)) {
                $disk->delete($document->file_path);
            }
        });
    }
}
