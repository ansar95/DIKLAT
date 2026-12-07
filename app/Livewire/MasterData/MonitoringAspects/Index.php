<?php

namespace App\Livewire\MasterData\MonitoringAspects;

use App\Actions\Master\MonitoringAspect\CreateMonitoringAspectAction;
use App\Actions\Master\MonitoringAspect\DeleteMonitoringAspectAction;
use App\Actions\Master\MonitoringAspect\ToggleMonitoringAspectActiveAction;
use App\Actions\Master\MonitoringAspect\UpdateMonitoringAspectAction;
use App\Http\Requests\Master\StoreMonitoringAspectRequest;
use App\Http\Requests\Master\UpdateMonitoringAspectRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\MonitoringAspect;
use App\Services\Master\MonitoringAspectService;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Aspek Pemantauan Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Aspek Pemantauan Magang';

    public string $description = 'Kelola aspek yang dinilai pada Lembar Pemantauan Magang.';

    #[Url(as: 'tipe')]
    public string $filterType = '';

    public string $code = '';

    public string $name = '';

    public string $assessment_type = 'yes_no';

    public string $options_text = '';

    public ?string $min_score = null;

    public ?string $max_score = null;

    public int $sort_order = 0;

    public bool $is_required = true;

    public bool $is_active = true;

    public string $description_text = '';

    public function mount(): void
    {
        if (! request()->has('sort')) {
            $this->sort = 'sort_order';
            $this->direction = 'asc';
        }
    }

    public function updatingFilterType(): void
    {
        $this->resetPage();
    }

    public function render(MonitoringAspectService $service)
    {
        return view('livewire.master-data.monitoring-aspects.index', [
            'records' => $service->list($this->tableParams($this->filters())),
            'types' => MonitoringAssessmentType::cases(),
            'detail' => $this->detailId ? MonitoringAspect::query()->findOrFail($this->detailId) : null,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MonitoringAspectService::class)->list($this->tableParams($this->filters()));
    }

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        return $this->filterType !== '' ? ['assessment_type' => $this->filterType] : [];
    }

    protected function fillForm(string $id): void
    {
        /** @var MonitoringAspect $record */
        $record = app(MonitoringAspectService::class)->find($id);

        $this->code = $record->code;
        $this->name = $record->name;
        $this->assessment_type = $record->assessment_type->value;
        $this->options_text = implode("\n", $record->options ?? []);
        $this->min_score = $record->min_score !== null ? (string) $record->min_score : null;
        $this->max_score = $record->max_score !== null ? (string) $record->max_score : null;
        $this->sort_order = $record->sort_order;
        $this->is_required = $record->is_required;
        $this->is_active = $record->is_active;
        $this->description_text = $record->description ?? '';
    }

    protected function resetFormState(): void
    {
        $this->code = '';
        $this->name = '';
        $this->assessment_type = MonitoringAssessmentType::YesNo->value;
        $this->options_text = '';
        $this->min_score = null;
        $this->max_score = null;
        $this->sort_order = (int) MonitoringAspect::query()->max('sort_order') + 1;
        $this->is_required = true;
        $this->is_active = true;
        $this->description_text = '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'code' => strtoupper(trim($this->code)),
            'name' => $this->name,
            'assessment_type' => $this->assessment_type,
            'options' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $this->options_text) ?: []), 'strlen')),
            'min_score' => $this->min_score === '' ? null : $this->min_score,
            'max_score' => $this->max_score === '' ? null : $this->max_score,
            'sort_order' => $this->sort_order,
            'is_required' => $this->is_required,
            'is_active' => $this->is_active,
            'description' => $this->description_text ?: null,
        ];
    }

    public function save(CreateMonitoringAspectAction $create, UpdateMonitoringAspectAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateMonitoringAspectRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Aspek pemantauan berhasil diperbarui. Perubahan berlaku untuk lembar pemantauan baru.');
        } else {
            $validated = $this->validateFormRequest(StoreMonitoringAspectRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Aspek pemantauan berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteMonitoringAspectAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        try {
            $delete->execute($this->deletingId);
            $this->toastSuccess('Aspek pemantauan berhasil dihapus.');
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first());
        }

        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleMonitoringAspectActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status aspek pemantauan berhasil diubah.');
    }
}
