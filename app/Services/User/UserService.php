<?php

namespace App\Services\User;

use App\DTOs\User\UserData;
use App\Events\User\UserActivated;
use App\Events\User\UserCreated;
use App\Events\User\UserDeactivated;
use App\Events\User\UserPasswordReset;
use App\Events\User\UserRoleChanged;
use App\Events\User\UserUpdated;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Concerns\MasterService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserService extends MasterService
{
    public function __construct(
        UserRepository $repository,
    ) {
        parent::__construct($repository);
    }

    public function list(array $params = []): LengthAwarePaginator
    {
        $params['with'] = ['roles'];

        return parent::list($params);
    }

    public function find(string $id): Model
    {
        return $this->repository->findDetailed($id);
    }

    public function createFromDto(UserData $data, ?UploadedFile $avatar = null, ?string $plainPassword = null): User
    {
        return DB::transaction(function () use ($data, $avatar, $plainPassword) {
            $payload = $data->toArray();

            if ($avatar) {
                $payload['avatar_path'] = $this->storeAvatar($avatar);
            }

            if ($plainPassword) {
                // Cast `hashed` pada model yang meng-hash; jangan Hash::make di sini.
                $payload['password'] = $plainPassword;
            }

            if (($payload['is_active'] ?? false) && empty($payload['activated_at'])) {
                $payload['activated_at'] = now();
            }

            /** @var User $user */
            $user = $this->repository->create($payload);

            event(new UserCreated($user, $plainPassword));

            return $user->fresh(['roles', 'permissionOverrides.permission']);
        });
    }

    public function updateFromDto(
        string $id,
        UserData $data,
        ?UploadedFile $avatar = null,
        bool $removeAvatar = false,
    ): User {
        return DB::transaction(function () use ($id, $data, $avatar, $removeAvatar) {
            /** @var User $user */
            $user = $this->repository->findOrFail($id);
            $before = $this->snapshot($user);
            $payload = $data->toArray();

            unset($payload['password']);

            if ($removeAvatar && $user->avatar_path) {
                $this->deleteAvatarFile($user->avatar_path);
                $payload['avatar_path'] = null;
            }

            if ($avatar) {
                if ($user->avatar_path) {
                    $this->deleteAvatarFile($user->avatar_path);
                }
                $payload['avatar_path'] = $this->storeAvatar($avatar);
            } else {
                unset($payload['avatar_path']);
            }

            if (! ($payload['is_active'] ?? $user->is_active) && $user->is_active) {
                $payload['activated_at'] = null;
            }

            if (($payload['is_active'] ?? false) && ! $user->is_active && empty($payload['activated_at'])) {
                $payload['activated_at'] = now();
            }

            /** @var User $updated */
            $updated = $this->repository->update($id, $payload);

            event(new UserUpdated($updated, $before, $this->snapshot($updated)));

            return $updated->fresh(['roles', 'permissionOverrides.permission']);
        });
    }

    public function toggleActive(string $id): User
    {
        return DB::transaction(function () use ($id) {
            /** @var User $user */
            $user = $this->repository->toggleActive($id);

            if ($user->is_active) {
                $user->update(['activated_at' => $user->activated_at ?? now()]);
                event(new UserActivated($user));
            } else {
                $user->update(['activated_at' => null]);
                event(new UserDeactivated($user));
            }

            return $user->fresh(['roles']);
        });
    }

    public function resetPassword(string $id, ?string $plainPassword = null): User
    {
        return DB::transaction(function () use ($id, $plainPassword) {
            $password = $plainPassword ?? Str::password(12);

            /** @var User $user */
            $user = $this->repository->update($id, [
                'password' => $password,
            ]);

            event(new UserPasswordReset($user, $password));

            return $user;
        });
    }

    /**
     * @param  list<int>  $roleIds
     */
    public function syncRoles(string $id, array $roleIds): User
    {
        return DB::transaction(function () use ($id, $roleIds) {
            /** @var User $user */
            $user = $this->repository->findOrFail($id);
            $previousRoles = $user->roles->pluck('name')->all();

            $updated = $this->repository->syncRoles($user, $roleIds);

            event(new UserRoleChanged(
                $updated,
                $previousRoles,
                $updated->roles->pluck('name')->all(),
            ));

            return $updated;
        });
    }

    /**
     * @param  array<int, string>  $overrides
     */
    public function syncPermissionOverrides(string $id, array $overrides): User
    {
        return DB::transaction(function () use ($id, $overrides) {
            /** @var User $user */
            $user = $this->repository->findOrFail($id);

            return $this->repository->syncPermissionOverrides($user, $overrides);
        });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, User>
     */
    public function forExport(array $params = []): Collection
    {
        return $this->repository->exportQuery($params);
    }

    protected function storeAvatar(UploadedFile $avatar): string
    {
        return $avatar->store('users/avatars', 'public');
    }

    protected function deleteAvatarFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'work_unit' => $user->work_unit,
            'position' => $user->position,
            'email_notifications' => $user->email_notifications,
        ];
    }
}
