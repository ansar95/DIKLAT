<?php

namespace App\Livewire\Permissions;

use App\Actions\Permission\CreatePermissionAction;
use App\Actions\Permission\DeletePermissionAction;
use App\Actions\Permission\UpdatePermissionAction;
use App\Http\Requests\Permission\StorePermissionRequest;
use App\Http\Requests\Permission\UpdatePermissionRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Permission;
use App\Services\Permission\PermissionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Permission')]
class Index extends Component
{
    use AuthorizesRequests;
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Permission';

    public string $description = 'Kelola definisi izin akses per modul.';

    public string $name = '';

    public string $module = '';

    public string $label = '';

    public string $description_field = '';

    public int $sort_order = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Permission::class);
    }

    public function render(PermissionService $permissionService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $permissionService->find($this->detailId);
        }

        $records = $permissionService->list($this->tableParams());
        $grouped = $records->getCollection()->groupBy(fn ($p) => $p->module ?? 'general');

        return view('livewire.permissions.index', [
            'records' => $records,
            'grouped' => $grouped,
            'detail' => $detail,
            'moduleLabels' => config('permissions.modules', []),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(PermissionService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(PermissionService::class)->find($id);

        $this->name = $record->name;
        $this->module = $record->module ?? '';
        $this->label = $record->label ?? '';
        $this->description_field = $record->description ?? '';
        $this->sort_order = (int) ($record->sort_order ?? 0);
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->module = '';
        $this->label = '';
        $this->description_field = '';
        $this->sort_order = 0;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'name' => $this->name,
            'module' => $this->module,
            'label' => $this->label ?: null,
            'description' => $this->description_field ?: null,
            'sort_order' => $this->sort_order,
        ];
    }

    public function openCreate(): void
    {
        $this->authorize('create', Permission::class);
        $this->resetFormState();
        $this->editingId = null;
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function openEdit(string $id): void
    {
        $permission = Permission::query()->findOrFail($id);
        $this->authorize('update', $permission);
        $this->resetValidation();
        $this->editingId = $id;
        $this->fillForm($id);
        $this->showForm = true;
        $this->showDetail = false;
    }

    public function save(CreatePermissionAction $create, UpdatePermissionAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $permission = Permission::query()->findOrFail($this->editingId);
            $this->authorize('update', $permission);
            $validated = $this->validateFormRequest(UpdatePermissionRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Permission berhasil diperbarui.');
        } else {
            $this->authorize('create', Permission::class);
            $validated = $this->validateFormRequest(StorePermissionRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Permission berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeletePermissionAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $permission = Permission::query()->findOrFail($this->deletingId);
        $this->authorize('delete', $permission);

        $delete->execute($this->deletingId);
        $this->toastSuccess('Permission berhasil dihapus.');
        $this->closePanels();
    }
}
