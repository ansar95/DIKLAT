<?php

namespace App\Livewire\Applicants;

use App\Actions\Applicant\DeleteApplicantAction;
use App\Actions\Applicant\ToggleApplicantActiveAction;
use App\Exports\ApplicantsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\StudyProgram;
use App\Services\Applicant\ApplicantService;
use App\Support\Enums\Gender;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Data Pemohon')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Data Pemohon';

    public string $description = 'Kelola data pemohon izin penelitian dan pengambilan data.';

    #[Url]
    public string $campus_id = '';

    #[Url]
    public string $education_level_id = '';

    #[Url]
    public string $study_program_id = '';

    #[Url]
    public string $gender = '';

    public function render(ApplicantService $service)
    {
        return view('livewire.applicants.index', [
            'records' => $service->list($this->listParams()),
            'campuses' => Campus::query()->active()->orderBy('name')->get(['id', 'name']),
            'educationLevels' => EducationLevel::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'studyPrograms' => $this->campus_id
                ? StudyProgram::query()->where('campus_id', $this->campus_id)->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'genders' => Gender::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ApplicantService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function updatedCampusId(): void
    {
        $this->study_program_id = '';
        $this->resetPage();
    }

    public function updatingEducationLevelId(): void
    {
        $this->resetPage();
    }

    public function updatingStudyProgramId(): void
    {
        $this->resetPage();
    }

    public function updatingGender(): void
    {
        $this->resetPage();
    }

    public function delete(DeleteApplicantAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Pemohon berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleApplicantActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status pemohon berhasil diubah.');
    }

    public function exportExcel()
    {
        return Excel::download(
            new ApplicantsExport($this->listParams()),
            'pemohon-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportCsv()
    {
        return Excel::download(
            new ApplicantsExport($this->listParams()),
            'pemohon-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    public function exportPdf()
    {
        $records = app(ApplicantService::class)->forExport($this->listParams());

        $pdf = Pdf::loadView('exports.applicants-pdf', [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'pemohon-'.now()->format('Ymd-His').'.pdf',
        );
    }

    public function printData(): StreamedResponse
    {
        $records = app(ApplicantService::class)->forExport($this->listParams());

        return response()->streamDownload(function () use ($records): void {
            echo view('exports.applicants-print', [
                'records' => $records,
                'generatedAt' => now(),
            ])->render();
        }, 'pemohon-cetak-'.now()->format('Ymd-His').'.html', [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return $this->tableParams([
            'campus_id' => $this->campus_id,
            'education_level_id' => $this->education_level_id,
            'study_program_id' => $this->study_program_id,
            'gender' => $this->gender,
        ]);
    }
}
