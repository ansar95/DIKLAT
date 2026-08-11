<?php

namespace App\Observers;

use App\Models\User;
use App\Observers\Concerns\BaseObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UserObserver extends BaseObserver
{
    public function created(Model $model): void
    {
        if ($model instanceof User) {
            Log::info('User created', ['user_id' => $model->id, 'username' => $model->username]);
        }
    }

    public function updated(Model $model): void
    {
        if ($model instanceof User && $model->wasChanged('is_active')) {
            Log::info('User active status changed', [
                'user_id' => $model->id,
                'is_active' => $model->is_active,
            ]);
        }
    }

    public function forceDeleted(Model $model): void
    {
        if (! $model instanceof User) {
            return;
        }

        if ($model->avatar_path && Storage::disk('public')->exists($model->avatar_path)) {
            Storage::disk('public')->delete($model->avatar_path);
        }
    }
}
