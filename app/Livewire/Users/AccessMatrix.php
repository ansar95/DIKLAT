<?php

namespace App\Livewire\Users;

use App\Actions\User\SyncUserPermissionsAction;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Models\User;
use App\Services\Permission\PermissionService;
use App\Services\User\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Hak Akses Pengguna')]
class AccessMatrix extends Component
{
    use AuthorizesRequests;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Hak Akses Pengguna';

    public string $description = 'Override permission per pengguna (inherit, allow, deny).';

    public ?string $userId = null;

    /** @var array<int, string> */
    public array $overrides = [];

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedUserId(): void
    {
        $this->loadUserOverrides();
    }

    protected function loadUserOverrides(): void
    {
        if (! $this->userId) {
            $this->overrides = [];

            return;
        }

        $user = app(UserService::class)->find($this->userId);
        $this->authorize('managePermissions', $user);

        $this->overrides = [];

        foreach ($user->permissionOverrides as $override) {
            $this->overrides[(int) $override->permission_id] = $override->type->value;
        }
    }

    public function setOverride(int $permissionId, string $value): void
    {
        if (! $this->userId) {
            return;
        }

        $user = User::query()->findOrFail($this->userId);
        $this->authorize('managePermissions', $user);

        if ($value === 'inherit') {
            unset($this->overrides[$permissionId]);
        } else {
            $this->overrides[$permissionId] = $value;
        }
    }

    public function save(SyncUserPermissionsAction $sync): void
    {
        if (! $this->userId) {
            return;
        }

        $user = User::query()->findOrFail($this->userId);
        $this->authorize('managePermissions', $user);

        $payload = [];
        foreach ($this->overrides as $permissionId => $type) {
            $payload[(int) $permissionId] = $type;
        }

        $sync->execute($this->userId, $payload);
        $this->toastSuccess('Hak akses pengguna disimpan.');
        $this->loadUserOverrides();
    }

    public function render(UserService $userService, PermissionService $permissionService)
    {
        $selectedUser = $this->userId ? $userService->find($this->userId) : null;

        return view('livewire.users.access-matrix', [
            'users' => $userService->list(['per_page' => 100, 'status' => 'active'])->items(),
            'groupedPermissions' => $permissionService->groupedByModule(),
            'moduleLabels' => config('permissions.modules', []),
            'selectedUser' => $selectedUser,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
