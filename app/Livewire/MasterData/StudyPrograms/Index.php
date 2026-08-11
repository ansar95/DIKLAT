<?php

namespace App\Livewire\MasterData\StudyPrograms;

use App\Actions\Master\StudyProgram\CreateStudyProgramAction;
use App\Actions\Master\StudyProgram\DeleteStudyProgramAction;
use App\Actions\Master\StudyProgram\ToggleStudyProgramActiveAction;
use App\Actions\Master\StudyProgram\UpdateStudyProgramAction;
use App\Http\Requests\Master\StoreStudyProgramRequest;
use App\Http\Requests\Master\UpdateStudyProgramRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Campus;
use App\Services\Master\CampusService;
use App\Services\Master\StudyProgramService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Program Studi')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Program Studi';

    public string $description = 'Kelola program studi per kampus.';

    #[Url(as: 'campus')]
    public string $filterCampusId = '';

    public string $campus_id = '';

    public string $name = '';

    public string $code = '';

    public bool $is_active = true;

    public function updatingFilterCampusId(): void
    {
        $this->resetPage();
    }

    public function render(StudyProgramService $studyProgramService, CampusService $campusService)
    {
        $filters = [];
        if ($this->filterCampusId !== '') {
            $filters['campus_id'] = $this->filterCampusId;
        }

        $detail = null;
        if ($this->detailId) {
            $detail = $studyProgramService->find($this->detailId);
            $detail->load('campus');
        }

        return view('livewire.master-data.study-programs.index', [
            'records' => $studyProgramService->list(array_merge($this->tableParams($filters), ['with' => ['campus']])),
            'campuses' => $this->campusOptions($campusService),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        $filters = $this->filterCampusId !== '' ? ['campus_id' => $this->filterCampusId] : [];

        return app(StudyProgramService::class)->list($this->tableParams($filters));
    }

    /**
     * @return Collection<int, Campus>
     */
    protected function campusOptions(CampusService $campusService): Collection
    {
        return $campusService->list(['per_page' => 100, 'status' => 'active'])->getCollection();
    }

    protected function fillForm(string $id): void
    {
        $record = app(StudyProgramService::class)->find($id);

        $this->campus_id = $record->campus_id;
        $this->name = $record->name;
        $this->code = $record->code ?? '';
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->campus_id = $this->filterCampusId;
        $this->name = '';
        $this->code = '';
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'campus_id' => $this->campus_id,
            'name' => $this->name,
            'code' => $this->code ?: null,
            'is_active' => $this->is_active,
        ];
    }

    public function save(CreateStudyProgramAction $create, UpdateStudyProgramAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateStudyProgramRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Program studi berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreStudyProgramRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Program studi berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteStudyProgramAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Program studi berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleStudyProgramActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status program studi berhasil diubah.');
    }
}
