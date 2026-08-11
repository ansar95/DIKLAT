<?php

namespace App\Livewire\Roles;

use App\Actions\Role\CreateRoleAction;
use App\Actions\Role\DeleteRoleAction;
use App\Actions\Role\UpdateRoleAction;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Role;
use App\Services\Role\RoleService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Role')]
class Index extends Component
{
    use AuthorizesRequests;
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Role';

    public string $description = 'Kelola peran pengguna dan label tampilan.';

    public string $name = '';

    public string $label = '';

    public string $description_field = '';

    public string $color = '#6E0323';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('viewAny', Role::class);
    }

    public function render(RoleService $roleService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $roleService->find($this->detailId);
        }

        return view('livewire.roles.index', [
            'records' => $roleService->list($this->tableParams()),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(RoleService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(RoleService::class)->find($id);

        $this->name = $record->name;
        $this->label = $record->label ?? '';
        $this->description_field = $record->description ?? '';
        $this->color = $record->color ?? '#6E0323';
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->label = '';
        $this->description_field = '';
        $this->color = '#6E0323';
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label ?: null,
            'description' => $this->description_field ?: null,
            'color' => $this->color ?: null,
            'is_active' => $this->is_active,
        ];
    }

    public function openCreate(): void
    {
        $this->authorize('create', Role::class);
        $this->resetFormState();
        $this->editingId = null;
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openEdit(string $id): void
    {
        $role = Role::query()->findOrFail($id);
        $this->authorize('update', $role);
        $this->resetValidation();
        $this->editingId = $id;
        $this->fillForm($id);
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function save(CreateRoleAction $create, UpdateRoleAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $role = Role::query()->findOrFail($this->editingId);
            $this->authorize('update', $role);
            $validated = $this->validateFormRequest(UpdateRoleRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Role berhasil diperbarui.');
        } else {
            $this->authorize('create', Role::class);
            $validated = $this->validateFormRequest(StoreRoleRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Role berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteRoleAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $role = Role::query()->findOrFail($this->deletingId);
        $this->authorize('delete', $role);

        $delete->execute($this->deletingId);
        $this->toastSuccess('Role berhasil dihapus.');
        $this->closePanels();
    }
}
