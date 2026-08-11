<?php

namespace App\Livewire\MasterData\EducationLevels;

use App\Actions\Master\EducationLevel\CreateEducationLevelAction;
use App\Actions\Master\EducationLevel\DeleteEducationLevelAction;
use App\Actions\Master\EducationLevel\ToggleEducationLevelActiveAction;
use App\Actions\Master\EducationLevel\UpdateEducationLevelAction;
use App\Http\Requests\Master\StoreEducationLevelRequest;
use App\Http\Requests\Master\UpdateEducationLevelRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\EducationLevelService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jenjang Pendidikan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Jenjang Pendidikan';

    public string $description = 'Kelola referensi jenjang pendidikan pemohon.';

    public string $name = '';

    public string $code = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public function render(EducationLevelService $educationLevelService)
    {
        return view('livewire.master-data.education-levels.index', [
            'records' => $educationLevelService->list($this->tableParams()),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(EducationLevelService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(EducationLevelService::class)->find($id);

        $this->name = $record->name;
        $this->code = $record->code;
        $this->sort_order = $record->sort_order ?? 0;
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->code = '';
        $this->sort_order = 0;
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }

    public function save(CreateEducationLevelAction $create, UpdateEducationLevelAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateEducationLevelRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Jenjang pendidikan berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreEducationLevelRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Jenjang pendidikan berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteEducationLevelAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Jenjang pendidikan berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleEducationLevelActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status jenjang pendidikan berhasil diubah.');
    }
}
