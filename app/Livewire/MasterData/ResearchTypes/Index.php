<?php

namespace App\Livewire\MasterData\ResearchTypes;

use App\Actions\Master\ResearchType\CreateResearchTypeAction;
use App\Actions\Master\ResearchType\DeleteResearchTypeAction;
use App\Actions\Master\ResearchType\ToggleResearchTypeActiveAction;
use App\Actions\Master\ResearchType\UpdateResearchTypeAction;
use App\Http\Requests\Master\StoreResearchTypeRequest;
use App\Http\Requests\Master\UpdateResearchTypeRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\ResearchTypeService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jenis Penelitian')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Jenis Penelitian';

    public string $description = 'Kelola klasifikasi jenis penelitian.';

    public string $name = '';

    public string $code = '';

    public string $description_field = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function render(ResearchTypeService $researchTypeService)
    {
        return view('livewire.master-data.research-types.index', [
            'records' => $researchTypeService->list($this->tableParams()),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ResearchTypeService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(ResearchTypeService::class)->find($id);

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

    public function save(CreateResearchTypeAction $create, UpdateResearchTypeAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateResearchTypeRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Jenis penelitian berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreResearchTypeRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Jenis penelitian berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteResearchTypeAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Jenis penelitian berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleResearchTypeActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status jenis penelitian berhasil diubah.');
    }
}
