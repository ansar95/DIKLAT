<?php

namespace App\Observers;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Observers\Concerns\BaseObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ApplicationObserver extends BaseObserver
{
    public function forceDeleted(Model $model): void
    {
        if (! $model instanceof Application) {
            return;
        }

        $model->documents()->withTrashed()->get()->each(function (ApplicationDocument $document): void {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
        });
    }
}
