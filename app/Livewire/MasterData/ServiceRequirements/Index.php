<?php

namespace App\Livewire\MasterData\ServiceRequirements;

use App\Actions\Master\ServiceRequirement\CreateServiceRequirementAction;
use App\Actions\Master\ServiceRequirement\DeleteServiceRequirementAction;
use App\Actions\Master\ServiceRequirement\ToggleServiceRequirementActiveAction;
use App\Actions\Master\ServiceRequirement\UpdateServiceRequirementAction;
use App\Http\Requests\Master\StoreServiceRequirementRequest;
use App\Http\Requests\Master\UpdateServiceRequirementRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Service;
use App\Services\Master\ServiceRequirementService;
use App\Services\Master\ServiceService;
use App\Support\Enums\RequirementCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Persyaratan Layanan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Persyaratan Layanan';

    public string $description = 'Kelola dokumen dan berkas wajib per layanan.';

    #[Url(as: 'service')]
    public string $filterServiceId = '';

    #[Url(as: 'kategori')]
    public string $filterCategory = '';

    public string $service_id = '';

    public string $category = 'application';

    public string $name = '';

    public string $code = '';

    public bool $is_required = true;

    public string $allowed_mimes = 'pdf,jpg,png';

    public int $max_size_kb = 2048;

    public string $notes = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function updatingFilterServiceId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCategory(): void
    {
        $this->resetPage();
    }

    public function render(ServiceRequirementService $requirementService, ServiceService $serviceService)
    {
        $filters = $this->listFilters();

        $detail = null;
        if ($this->detailId) {
            $detail = $requirementService->find($this->detailId);
            $detail->load('service');
        }

        return view('livewire.master-data.service-requirements.index', [
            'records' => $requirementService->list(array_merge($this->tableParams($filters), ['with' => ['service']])),
            'services' => $this->serviceOptions($serviceService),
            'categories' => RequirementCategory::cases(),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ServiceRequirementService::class)->list($this->tableParams($this->listFilters()));
    }

    /**
     * @return array<string, string>
     */
    protected function listFilters(): array
    {
        return array_filter([
            'service_id' => $this->filterServiceId,
            'category' => RequirementCategory::tryFrom($this->filterCategory)?->value ?? '',
        ], fn (string $value) => $value !== '');
    }

    /**
     * @return Collection<int, Service>
     */
    protected function serviceOptions(ServiceService $serviceService): Collection
    {
        return $serviceService->list(['per_page' => 100, 'status' => 'active'])->getCollection();
    }

    protected function fillForm(string $id): void
    {
        $record = app(ServiceRequirementService::class)->find($id);

        $this->service_id = (string) $record->service_id;
        $this->category = $record->category?->value ?? RequirementCategory::Application->value;
        $this->name = $record->name;
        $this->code = $record->code;
        $this->is_required = $record->is_required;
        $this->allowed_mimes = $record->allowed_mimes;
        $this->max_size_kb = $record->max_size_kb;
        $this->notes = $record->notes ?? '';
        $this->is_active = $record->is_active;
        $this->sort_order = $record->sort_order ?? 0;
    }

    protected function resetFormState(): void
    {
        $this->service_id = $this->filterServiceId;
        $this->category = RequirementCategory::tryFrom($this->filterCategory)?->value ?? RequirementCategory::Application->value;
        $this->name = '';
        $this->code = '';
        $this->is_required = true;
        $this->allowed_mimes = 'pdf,jpg,png';
        $this->max_size_kb = 2048;
        $this->notes = '';
        $this->is_active = true;
        $this->sort_order = 0;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        $requiresService = RequirementCategory::tryFrom($this->category)?->requiresService() ?? true;

        return [
            'service_id' => $requiresService ? $this->service_id : null,
            'category' => $this->category,
            'name' => $this->name,
            'code' => $this->code,
            'is_required' => $this->is_required,
            'allowed_mimes' => $this->allowed_mimes,
            'max_size_kb' => $this->max_size_kb,
            'notes' => $this->notes ?: null,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }

    public function save(CreateServiceRequirementAction $create, UpdateServiceRequirementAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateServiceRequirementRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Persyaratan berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreServiceRequirementRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Persyaratan berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteServiceRequirementAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Persyaratan berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleServiceRequirementActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status persyaratan berhasil diubah.');
    }
}
