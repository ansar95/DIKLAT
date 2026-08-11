<?php

namespace App\Livewire\Roles;

use App\Actions\Role\SyncRolePermissionsAction;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Models\Role;
use App\Services\Permission\PermissionService;
use App\Services\Role\RoleService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Hak Akses Role')]
class AccessMatrix extends Component
{
    use AuthorizesRequests;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Hak Akses Role';

    public string $description = 'Atur permission yang dimiliki setiap role.';

    public ?string $roleId = null;

    /** @var list<int> */
    public array $selectedPermissionIds = [];

    public function mount(?Role $role = null): void
    {
        $this->authorize('viewAny', Role::class);

        if ($role) {
            $this->roleId = (string) $role->id;
            $this->loadRolePermissions();
        }
    }

    public function updatedRoleId(): void
    {
        $this->loadRolePermissions();
    }

    protected function loadRolePermissions(): void
    {
        if (! $this->roleId) {
            $this->selectedPermissionIds = [];

            return;
        }

        $role = Role::query()->findOrFail($this->roleId);
        $this->authorize('managePermissions', $role);

        $this->selectedPermissionIds = $role->permissions
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function togglePermission(int $permissionId, SyncRolePermissionsAction $sync): void
    {
        if (! $this->roleId) {
            return;
        }

        $role = Role::query()->findOrFail($this->roleId);
        $this->authorize('managePermissions', $role);

        if (in_array($permissionId, $this->selectedPermissionIds, true)) {
            $this->selectedPermissionIds = array_values(array_diff($this->selectedPermissionIds, [$permissionId]));
        } else {
            $this->selectedPermissionIds[] = $permissionId;
        }

        $sync->execute($this->roleId, $this->selectedPermissionIds);
        $this->toastSuccess('Hak akses role diperbarui.');
    }

    public function selectAllInModule(string $module, PermissionService $permissionService, SyncRolePermissionsAction $sync): void
    {
        if (! $this->roleId) {
            return;
        }

        $role = Role::query()->findOrFail($this->roleId);
        $this->authorize('managePermissions', $role);

        $modulePermissionIds = collect($permissionService->groupedByModule()[$module] ?? [])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->selectedPermissionIds = array_values(array_unique(array_merge(
            $this->selectedPermissionIds,
            $modulePermissionIds,
        )));

        $sync->execute($this->roleId, $this->selectedPermissionIds);
        $this->toastSuccess('Semua izin modul dipilih.');
    }

    public function deselectAllInModule(string $module, PermissionService $permissionService, SyncRolePermissionsAction $sync): void
    {
        if (! $this->roleId) {
            return;
        }

        $role = Role::query()->findOrFail($this->roleId);
        $this->authorize('managePermissions', $role);

        $modulePermissionIds = collect($permissionService->groupedByModule()[$module] ?? [])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->selectedPermissionIds = array_values(array_diff(
            $this->selectedPermissionIds,
            $modulePermissionIds,
        ));

        $sync->execute($this->roleId, $this->selectedPermissionIds);
        $this->toastSuccess('Semua izin modul dihapus.');
    }

    public function render(RoleService $roleService, PermissionService $permissionService)
    {
        return view('livewire.roles.access-matrix', [
            'roles' => $roleService->list(['per_page' => 100, 'status' => 'active'])->items(),
            'groupedPermissions' => $permissionService->groupedByModule(),
            'moduleLabels' => config('permissions.modules', []),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
