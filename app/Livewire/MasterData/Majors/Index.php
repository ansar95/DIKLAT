<?php

namespace App\Livewire\MasterData\Majors;

use App\Actions\Master\Major\CreateMajorAction;
use App\Actions\Master\Major\DeleteMajorAction;
use App\Actions\Master\Major\ToggleMajorActiveAction;
use App\Actions\Master\Major\UpdateMajorAction;
use App\Http\Requests\Master\StoreMajorRequest;
use App\Http\Requests\Master\UpdateMajorRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\StudyProgram;
use App\Services\Master\MajorService;
use App\Services\Master\StudyProgramService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jurusan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Jurusan';

    public string $description = 'Kelola jurusan per program studi.';

    #[Url(as: 'program')]
    public string $filterStudyProgramId = '';

    public string $study_program_id = '';

    public string $name = '';

    public string $code = '';

    public bool $is_active = true;

    public function updatingFilterStudyProgramId(): void
    {
        $this->resetPage();
    }

    public function render(MajorService $majorService, StudyProgramService $studyProgramService)
    {
        $filters = [];
        if ($this->filterStudyProgramId !== '') {
            $filters['study_program_id'] = $this->filterStudyProgramId;
        }

        $detail = null;
        if ($this->detailId) {
            $detail = $majorService->find($this->detailId);
            $detail->load('studyProgram.campus');
        }

        return view('livewire.master-data.majors.index', [
            'records' => $majorService->list(array_merge($this->tableParams($filters), ['with' => ['studyProgram.campus']])),
            'studyPrograms' => $this->studyProgramOptions($studyProgramService),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        $filters = $this->filterStudyProgramId !== '' ? ['study_program_id' => $this->filterStudyProgramId] : [];

        return app(MajorService::class)->list($this->tableParams($filters));
    }

    /**
     * @return Collection<int, StudyProgram>
     */
    protected function studyProgramOptions(StudyProgramService $studyProgramService): Collection
    {
        return $studyProgramService->list([
            'per_page' => 200,
            'status' => 'active',
            'with' => ['campus'],
        ])->getCollection();
    }

    protected function fillForm(string $id): void
    {
        $record = app(MajorService::class)->find($id);

        $this->study_program_id = $record->study_program_id;
        $this->name = $record->name;
        $this->code = $record->code ?? '';
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->study_program_id = $this->filterStudyProgramId;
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
            'study_program_id' => $this->study_program_id,
            'name' => $this->name,
            'code' => $this->code ?: null,
            'is_active' => $this->is_active,
        ];
    }

    public function save(CreateMajorAction $create, UpdateMajorAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateMajorRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Jurusan berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreMajorRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Jurusan berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteMajorAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Jurusan berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleMajorActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status jurusan berhasil diubah.');
    }
}
