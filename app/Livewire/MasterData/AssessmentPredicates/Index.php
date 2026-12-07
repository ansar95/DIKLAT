<?php

namespace App\Livewire\MasterData\AssessmentPredicates;

use App\Actions\Master\AssessmentPredicate\CreateAssessmentPredicateAction;
use App\Actions\Master\AssessmentPredicate\DeleteAssessmentPredicateAction;
use App\Actions\Master\AssessmentPredicate\ToggleAssessmentPredicateActiveAction;
use App\Actions\Master\AssessmentPredicate\UpdateAssessmentPredicateAction;
use App\Http\Requests\Master\StoreAssessmentPredicateRequest;
use App\Http\Requests\Master\UpdateAssessmentPredicateRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\AssessmentPredicate;
use App\Services\Master\AssessmentPredicateService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Predikat Penilaian Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Predikat Penilaian Magang';

    public string $description = 'Kelola predikat dan rentang nilai untuk Penilaian Akhir Magang.';

    public string $code = '';

    public string $name = '';

    public ?string $min_score = null;

    public ?string $max_score = null;

    public string $description_text = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function mount(): void
    {
        if (! request()->has('sort')) {
            $this->sort = 'sort_order';
            $this->direction = 'asc';
        }
    }

    public function render(AssessmentPredicateService $service)
    {
        return view('livewire.master-data.assessment-predicates.index', [
            'records' => $service->list($this->tableParams()),
            'rangesConfigured' => $service->hasConfiguredRanges(),
            'detail' => $this->detailId ? AssessmentPredicate::query()->findOrFail($this->detailId) : null,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(AssessmentPredicateService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        /** @var AssessmentPredicate $record */
        $record = app(AssessmentPredicateService::class)->find($id);

        $this->code = $record->code;
        $this->name = $record->name;
        $this->min_score = $record->min_score !== null ? (string) $record->min_score : null;
        $this->max_score = $record->max_score !== null ? (string) $record->max_score : null;
        $this->description_text = $record->description ?? '';
        $this->is_active = $record->is_active;
        $this->sort_order = $record->sort_order;
    }

    protected function resetFormState(): void
    {
        $this->code = '';
        $this->name = '';
        $this->min_score = null;
        $this->max_score = null;
        $this->description_text = '';
        $this->is_active = true;
        $this->sort_order = (int) AssessmentPredicate::query()->max('sort_order') + 1;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'code' => strtoupper(trim($this->code)),
            'name' => $this->name,
            'min_score' => $this->min_score === '' ? null : $this->min_score,
            'max_score' => $this->max_score === '' ? null : $this->max_score,
            'description' => $this->description_text ?: null,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }

    public function save(CreateAssessmentPredicateAction $create, UpdateAssessmentPredicateAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateAssessmentPredicateRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Predikat berhasil diperbarui. Penilaian akhir yang sudah final tetap memakai predikat lamanya.');
        } else {
            $validated = $this->validateFormRequest(StoreAssessmentPredicateRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Predikat berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteAssessmentPredicateAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Predikat berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleAssessmentPredicateActiveAction $toggle): void
    {
        try {
            $toggle->execute($id);
            $this->toastSuccess('Status predikat berhasil diubah.');
        } catch (ValidationException $e) {
            $this->toastError(collect($e->errors())->flatten()->first());
        }
    }
}
