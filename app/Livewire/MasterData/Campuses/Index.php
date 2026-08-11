<?php

namespace App\Livewire\MasterData\Campuses;

use App\Actions\Master\Campus\CreateCampusAction;
use App\Actions\Master\Campus\DeleteCampusAction;
use App\Actions\Master\Campus\ToggleCampusActiveAction;
use App\Actions\Master\Campus\UpdateCampusAction;
use App\Http\Requests\Master\StoreCampusRequest;
use App\Http\Requests\Master\UpdateCampusRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\CampusService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Kampus')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Kampus';

    public string $description = 'Kelola data institusi pendidikan asal pemohon.';

    public string $name = '';

    public string $abbreviation = '';

    public string $city = '';

    public bool $is_active = true;

    public function render(CampusService $campusService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $campusService->find($this->detailId);
        }

        return view('livewire.master-data.campuses.index', [
            'records' => $campusService->list($this->tableParams()),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(CampusService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(CampusService::class)->find($id);

        $this->name = $record->name;
        $this->abbreviation = $record->abbreviation ?? '';
        $this->city = $record->city ?? '';
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->abbreviation = '';
        $this->city = '';
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'name' => $this->name,
            'abbreviation' => $this->abbreviation ?: null,
            'city' => $this->city ?: null,
            'is_active' => $this->is_active,
        ];
    }

    public function save(CreateCampusAction $create, UpdateCampusAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateCampusRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Kampus berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreCampusRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Kampus berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteCampusAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Kampus berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleCampusActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status kampus berhasil diubah.');
    }
}
