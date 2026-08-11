<?php

namespace App\Livewire\Users;

use App\Actions\User\CreateUserAction;
use App\Actions\User\DeleteUserAction;
use App\Actions\User\ResetUserPasswordAction;
use App\Actions\User\SyncUserRolesAction;
use App\Actions\User\ToggleUserActiveAction;
use App\Actions\User\UpdateUserAction;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\User;
use App\Services\Role\RoleService;
use App\Services\User\UserService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Pengguna')]
class Index extends Component
{
    use AuthorizesRequests;
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public string $title = 'Pengguna';

    public string $description = 'Kelola akun petugas dan hak akses pengguna.';

    #[Url]
    public string $role_id = '';

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    public string $work_unit = '';

    public string $position = '';

    public bool $email_notifications = true;

    /** @var list<int|string> */
    public array $role_ids = [];

    public $avatar = null;

    public bool $remove_avatar = false;

    public bool $showResetPassword = false;

    public ?string $resetPasswordUserId = null;

    public string $newPassword = '';

    public bool $autoGeneratePassword = true;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatingRoleId(): void
    {
        $this->resetPage();
    }

    public function render(UserService $userService, RoleService $roleService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $userService->find($this->detailId);
        }

        return view('livewire.users.index', [
            'records' => $userService->list($this->tableParams([
                'role_id' => $this->role_id ?: null,
            ])),
            'detail' => $detail,
            'roles' => $roleService->list(['per_page' => 100, 'status' => 'active'])->items(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(UserService::class)->list($this->tableParams([
            'role_id' => $this->role_id ?: null,
        ]));
    }

    protected function fillForm(string $id): void
    {
        $record = app(UserService::class)->find($id);

        $this->name = $record->name;
        $this->username = $record->username;
        $this->email = $record->email;
        $this->phone = $record->phone ?? '';
        $this->is_active = $record->is_active;
        $this->work_unit = $record->work_unit ?? '';
        $this->position = $record->position ?? '';
        $this->email_notifications = $record->email_notifications;
        $this->role_ids = $record->roles->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->password = '';
        $this->password_confirmation = '';
        $this->avatar = null;
        $this->remove_avatar = false;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->username = '';
        $this->email = '';
        $this->phone = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->is_active = true;
        $this->work_unit = '';
        $this->position = '';
        $this->email_notifications = true;
        $this->role_ids = [];
        $this->avatar = null;
        $this->remove_avatar = false;
    }

    public function openCreate(): void
    {
        $this->authorize('create', User::class);
        $this->resetFormState();
        $this->editingId = null;
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openEdit(string $id): void
    {
        $user = User::query()->findOrFail($id);
        $this->authorize('update', $user);
        $this->resetValidation();
        $this->editingId = $id;
        $this->fillForm($id);
        $this->showForm = true;
        $this->showDetail = false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        $data = [
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'is_active' => $this->is_active,
            'work_unit' => $this->work_unit ?: null,
            'position' => $this->position ?: null,
            'email_notifications' => $this->email_notifications,
            'role_ids' => array_map('intval', $this->role_ids),
        ];

        if (! $this->editingId) {
            $data['password'] = $this->password;
            $data['password_confirmation'] = $this->password_confirmation;
        }

        if ($this->editingId) {
            $data['id'] = $this->editingId;
            $data['remove_avatar'] = $this->remove_avatar;
        }

        return $data;
    }

    public function save(
        CreateUserAction $create,
        UpdateUserAction $update,
        SyncUserRolesAction $syncRoles,
    ): void {
        $data = $this->formData();

        if ($this->editingId) {
            $user = User::query()->findOrFail($this->editingId);
            $this->authorize('update', $user);

            $validated = $this->validateFormRequest(UpdateUserRequest::class, $data);
            $update->execute($this->editingId, $validated, $this->avatar, $this->remove_avatar);

            if (auth()->user()?->can('manageRoles', $user)) {
                $syncRoles->execute($this->editingId, array_map('intval', $this->role_ids));
            }

            $this->toastSuccess('Pengguna berhasil diperbarui.');
        } else {
            $this->authorize('create', User::class);

            $validated = $this->validateFormRequest(StoreUserRequest::class, $data);
            $plainPassword = $validated['password'] ?? $this->password;
            $user = $create->execute($validated, $this->avatar, $plainPassword);

            if (! empty($this->role_ids)) {
                $syncRoles->execute($user->id, array_map('intval', $this->role_ids));
            }

            $this->toastSuccess('Pengguna berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteUserAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $user = User::query()->findOrFail($this->deletingId);
        $this->authorize('delete', $user);

        $delete->execute($this->deletingId);
        $this->toastSuccess('Pengguna berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleUserActiveAction $toggle): void
    {
        $user = User::query()->findOrFail($id);
        $this->authorize('update', $user);

        $toggle->execute($id);
        $this->toastSuccess('Status pengguna berhasil diubah.');
    }

    public function openResetPassword(string $id): void
    {
        $user = User::query()->findOrFail($id);
        $this->authorize('resetPassword', $user);

        $this->resetPasswordUserId = $id;
        $this->newPassword = '';
        $this->autoGeneratePassword = true;
        $this->showResetPassword = true;
    }

    public function closeResetPassword(): void
    {
        $this->showResetPassword = false;
        $this->resetPasswordUserId = null;
        $this->newPassword = '';
        $this->autoGeneratePassword = true;
    }

    public function submitResetPassword(ResetUserPasswordAction $action): void
    {
        if (! $this->resetPasswordUserId) {
            return;
        }

        $user = User::query()->findOrFail($this->resetPasswordUserId);
        $this->authorize('resetPassword', $user);

        if (! $this->autoGeneratePassword) {
            $this->validate([
                'newPassword' => ['required', 'string', 'min:8'],
            ], [], ['newPassword' => 'Password baru']);
        }

        $plain = $this->autoGeneratePassword ? null : $this->newPassword;
        $action->execute($this->resetPasswordUserId, $plain);

        $message = $this->autoGeneratePassword
            ? 'Password baru telah digenerate otomatis.'
            : 'Password berhasil direset.';

        $this->toastSuccess('Password direset.', $message);
        $this->closeResetPassword();
    }
}
