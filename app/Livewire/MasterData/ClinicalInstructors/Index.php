<?php

namespace App\Livewire\MasterData\ClinicalInstructors;

use App\Actions\Master\ClinicalInstructor\CreateClinicalInstructorAction;
use App\Actions\Master\ClinicalInstructor\DeleteClinicalInstructorAction;
use App\Actions\Master\ClinicalInstructor\ToggleClinicalInstructorActiveAction;
use App\Actions\Master\ClinicalInstructor\UpdateClinicalInstructorAction;
use App\Http\Requests\Master\StoreClinicalInstructorRequest;
use App\Http\Requests\Master\UpdateClinicalInstructorRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\HospitalUnit;
use App\Services\Master\ClinicalInstructorService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Clinical Instructor')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Clinical Instructor (CI)';

    public string $description = 'Kelola pembimbing klinik untuk penempatan peserta magang.';

    #[Url(as: 'unit')]
    public string $filterUnitId = '';

    public string $name = '';

    public string $identity_number = '';

    public string $hospital_unit_id = '';

    public string $position = '';

    public string $phone = '';

    public string $email = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function updatingFilterUnitId(): void
    {
        $this->resetPage();
    }

    public function render(ClinicalInstructorService $service)
    {
        $detail = null;

        if ($this->detailId) {
            $detail = ClinicalInstructor::query()
                ->with('unit')
                ->withCount(['penempatan as placement_count' => fn ($query) => $query->valid()])
                ->findOrFail($this->detailId);
        }

        return view('livewire.master-data.clinical-instructors.index', [
            'records' => $service->list(array_merge($this->tableParams($this->filters()), ['with' => ['unit']])),
            'units' => HospitalUnit::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'is_active']),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ClinicalInstructorService::class)->list($this->tableParams($this->filters()));
    }

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        return $this->filterUnitId !== '' ? ['hospital_unit_id' => $this->filterUnitId] : [];
    }

    protected function fillForm(string $id): void
    {
        $record = app(ClinicalInstructorService::class)->find($id);

        $this->name = $record->name;
        $this->identity_number = $record->identity_number ?? '';
        $this->hospital_unit_id = $record->hospital_unit_id ?? '';
        $this->position = $record->position ?? '';
        $this->phone = $record->phone ?? '';
        $this->email = $record->email ?? '';
        $this->is_active = $record->is_active;
        $this->sort_order = $record->sort_order ?? 0;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->identity_number = '';
        $this->hospital_unit_id = $this->filterUnitId;
        $this->position = '';
        $this->phone = '';
        $this->email = '';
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
            'identity_number' => $this->identity_number ?: null,
            'hospital_unit_id' => $this->hospital_unit_id ?: null,
            'position' => $this->position ?: null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }

    public function save(CreateClinicalInstructorAction $create, UpdateClinicalInstructorAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateClinicalInstructorRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Data CI berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreClinicalInstructorRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('CI berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteClinicalInstructorAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        try {
            $delete->execute($this->deletingId);
            $this->toastSuccess('CI berhasil dihapus.');
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first());
        }

        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleClinicalInstructorActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status CI berhasil diubah.');
    }
}
