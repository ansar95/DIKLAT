<?php

namespace App\Livewire\Magang\Penilaian;

use App\Actions\Magang\OpenMagangPenilaianRevisionAction;
use App\Actions\Magang\SaveMagangPenilaianAkhirAction;
use App\DTOs\Magang\MagangPenilaianAkhirData;
use App\Http\Requests\Magang\OpenMagangPenilaianRevisionRequest;
use App\Http\Requests\Magang\SaveMagangPenilaianAkhirRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use App\Services\Magang\MagangPenilaianAkhirService;
use App\Support\Enums\MagangAssessmentMethod;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penilaian Akhir Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $pesertaId;

    public string $method = '';

    public ?string $final_score = null;

    public ?string $predikat_id = null;

    public string $final_notes = '';

    public string $follow_up_summary = '';

    /** Drawer detail monitoring. */
    public bool $showForm = false;

    public string $detailPeriod = '';

    public bool $showFinalize = false;

    public bool $showRevision = false;

    public string $revision_reason = '';

    public function mount(string $peserta, MagangPenilaianAkhirService $service): void
    {
        $record = $service->find($peserta);
        Gate::authorize('view', [MagangPenilaianAkhir::class, $record]);

        $this->pesertaId = $record->id;
        $this->fillFromRecord($record, $service);
    }

    public function openMonitoring(string $periodKey = ''): void
    {
        $this->detailPeriod = $periodKey;
        $this->showForm = true;
    }

    public function closePanels(): void
    {
        $this->showForm = false;
        $this->showFinalize = false;
        $this->showRevision = false;
        $this->resetValidation();
    }

    public function fillFollowUpSummary(MagangPenilaianAkhirService $service): void
    {
        $this->follow_up_summary = $service->suggestedFollowUpSummary($service->recap($service->find($this->pesertaId)));
    }

    public function saveDraft(SaveMagangPenilaianAkhirAction $action): void
    {
        $this->authorizeFor('draft');
        $this->resetValidation();

        $action->execute($this->pesertaId, $this->validatedForm(), false);

        $this->toastSuccess('Draft penilaian akhir disimpan. Status: Dalam Proses.');
    }

    public function openFinalize(): void
    {
        $this->authorizeFor('finalize');
        $this->resetValidation();
        $this->showFinalize = true;
    }

    public function finalize(SaveMagangPenilaianAkhirAction $action): void
    {
        $this->authorizeFor('finalize');
        $this->resetValidation();

        $action->execute($this->pesertaId, $this->validatedForm(), true);

        $this->showFinalize = false;
        $this->toastSuccess('Penilaian akhir difinalisasi dan dikunci.');
    }

    public function openRevision(): void
    {
        $this->authorizeFor('revise');
        $this->revision_reason = '';
        $this->resetValidation();
        $this->showRevision = true;
    }

    public function submitRevision(OpenMagangPenilaianRevisionAction $action, MagangPenilaianAkhirService $service): void
    {
        $this->authorizeFor('revise');
        $this->resetValidation();

        $validated = $this->validateFormRequest(OpenMagangPenilaianRevisionRequest::class, ['reason' => $this->revision_reason]);
        $action->execute($this->pesertaId, $validated['reason']);

        $this->showRevision = false;
        $this->revision_reason = '';
        $this->fillFromRecord($service->find($this->pesertaId), $service);
        $this->toastSuccess('Revisi dibuka. Penilaian akhir kembali berstatus Dalam Proses.');
    }

    public function render(MagangPenilaianAkhirService $service)
    {
        $peserta = $service->find($this->pesertaId);
        $user = auth()->user();
        $recap = $service->recap($peserta);
        $readiness = $service->readinessIssues($peserta);
        $status = $service->statusFor($peserta, $readiness);
        $penilaian = $peserta->penilaianAkhir;
        $data = MagangPenilaianAkhirData::fromArray($this->formState());
        $editable = ! $penilaian?->isFinal() && ($penilaian !== null || $readiness === []);

        return view('livewire.magang.penilaian.show', [
            'peserta' => $peserta,
            'penilaian' => $penilaian,
            'recap' => $recap,
            'validPeriods' => collect($recap['periods'])->where('cancelled', false)->values(),
            'readiness' => $readiness,
            'status' => $status,
            'stages' => $service->stageProgress($peserta),
            'methods' => MagangAssessmentMethod::cases(),
            'selectedMethod' => $data->method,
            'predicates' => $service->predicateOptions(),
            'rangesConfigured' => $service->hasPredicateRanges(),
            'previewPredicate' => $editable ? $service->previewPredicate($data) : null,
            'finalizeIssues' => $editable ? $service->previewFinalizationIssues($peserta, $data) : [],
            'editable' => $editable,
            'canDraft' => $editable && Gate::forUser($user)->allows('draft', [MagangPenilaianAkhir::class, $peserta]),
            'canFinalize' => $editable && Gate::forUser($user)->allows('finalize', [MagangPenilaianAkhir::class, $peserta]),
            'canRevise' => $penilaian?->isFinal() === true && Gate::forUser($user)->allows('revise', [MagangPenilaianAkhir::class, $peserta]),
            'histories' => $penilaian?->histories->sortByDesc('occurred_at')->values() ?? collect(),
            'requireNotes' => (bool) config('diklat.magang.final_assessment.require_final_notes', true),
            'scoreMin' => config('diklat.magang.final_assessment.score_min', 0),
            'scoreMax' => config('diklat.magang.final_assessment.score_max', 100),
            'isReady' => $status !== MagangPenilaianAkhirStatus::NotReady,
        ])->layout('components.layouts.app', ['title' => 'Penilaian Akhir · '.$peserta->full_name]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formState(): array
    {
        return [
            'method' => $this->method,
            'final_score' => $this->final_score === '' ? null : $this->final_score,
            'predikat_id' => $this->predikat_id === '' ? null : $this->predikat_id,
            'final_notes' => $this->final_notes,
            'follow_up_summary' => $this->follow_up_summary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedForm(): array
    {
        return $this->validateFormRequest(SaveMagangPenilaianAkhirRequest::class, $this->formState());
    }

    protected function fillFromRecord(MagangPeserta $peserta, MagangPenilaianAkhirService $service): void
    {
        $penilaian = $peserta->penilaianAkhir;

        $this->method = ($penilaian?->method ?? MagangAssessmentMethod::default())->value;
        $this->final_score = $penilaian?->final_score !== null
            ? rtrim(rtrim(number_format($penilaian->final_score, 2, '.', ''), '0'), '.')
            : null;
        $this->predikat_id = $penilaian?->predikat_id;
        $this->final_notes = (string) $penilaian?->final_notes;
        $this->follow_up_summary = $penilaian
            ? (string) $penilaian->follow_up_summary
            : $service->suggestedFollowUpSummary($service->recap($peserta));
    }

    protected function authorizeFor(string $ability): void
    {
        $peserta = MagangPeserta::query()->with('penilaianAkhir')->findOrFail($this->pesertaId);
        Gate::authorize($ability, [MagangPenilaianAkhir::class, $peserta]);
    }
}
