<?php

namespace App\Livewire\MasterData\Services;

use App\Actions\Master\Service\CreateServiceAction;
use App\Actions\Master\Service\DeleteServiceAction;
use App\Actions\Master\Service\ToggleServiceActiveAction;
use App\Actions\Master\Service\UpdateServiceAction;
use App\Http\Requests\Master\StoreServiceRequest;
use App\Http\Requests\Master\UpdateServiceRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\ServiceService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Layanan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Layanan';

    public string $description = 'Kelola jenis layanan izin penelitian dan pengambilan data.';

    public string $name = '';

    public string $code = '';

    public string $description_field = '';

    public int $sla_days = 7;

    public bool $is_active = true;

    public string $icon = '';

    public string $badge_color = '';

    public int $sort_order = 0;

    public function render(ServiceService $service)
    {
        return view('livewire.master-data.services.index', [
            'records' => $service->list($this->tableParams()),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ServiceService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(ServiceService::class)->find($id);

        $this->name = $record->name;
        $this->code = $record->code;
        $this->description_field = $record->description ?? '';
        $this->sla_days = $record->sla_days;
        $this->is_active = $record->is_active;
        $this->icon = $record->icon ?? '';
        $this->badge_color = $record->badge_color ?? '';
        $this->sort_order = $record->sort_order ?? 0;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->code = '';
        $this->description_field = '';
        $this->sla_days = 7;
        $this->is_active = true;
        $this->icon = '';
        $this->badge_color = '';
        $this->sort_order = 0;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description_field ?: null,
            'sla_days' => $this->sla_days,
            'is_active' => $this->is_active,
            'icon' => $this->icon ?: null,
            'badge_color' => $this->badge_color ?: null,
            'sort_order' => $this->sort_order,
        ];
    }

    public function save(CreateServiceAction $create, UpdateServiceAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateServiceRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Layanan berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreServiceRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Layanan berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteServiceAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Layanan berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleServiceActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status layanan berhasil diubah.');
    }
}
