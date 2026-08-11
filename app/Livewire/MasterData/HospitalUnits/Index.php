<?php

namespace App\Livewire\MasterData\HospitalUnits;

use App\Actions\Master\HospitalUnit\CreateHospitalUnitAction;
use App\Actions\Master\HospitalUnit\DeleteHospitalUnitAction;
use App\Actions\Master\HospitalUnit\ToggleHospitalUnitActiveAction;
use App\Actions\Master\HospitalUnit\UpdateHospitalUnitAction;
use App\Http\Requests\Master\StoreHospitalUnitRequest;
use App\Http\Requests\Master\UpdateHospitalUnitRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\HospitalUnitService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Unit Instalasi')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Unit Instalasi';

    public string $description = 'Kelola unit tujuan penelitian di RSUD Daya.';

    public string $name = '';

    public string $code = '';

    public string $description_field = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function render(HospitalUnitService $hospitalUnitService)
    {
        return view('livewire.master-data.hospital-units.index', [
            'records' => $hospitalUnitService->list($this->tableParams()),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(HospitalUnitService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(HospitalUnitService::class)->find($id);

        $this->name = $record->name;
        $this->code = $record->code;
        $this->description_field = $record->description ?? '';
        $this->is_active = $record->is_active;
        $this->sort_order = $record->sort_order ?? 0;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->code = '';
        $this->description_field = '';
        $this->is_active = true;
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
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }

    public function save(CreateHospitalUnitAction $create, UpdateHospitalUnitAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateHospitalUnitRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Unit instalasi berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreHospitalUnitRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Unit instalasi berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteHospitalUnitAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Unit instalasi berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleHospitalUnitActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status unit instalasi berhasil diubah.');
    }
}
