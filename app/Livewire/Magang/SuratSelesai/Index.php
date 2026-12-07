<?php

namespace App\Livewire\Magang\SuratSelesai;

use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangSuratSelesai;
use App\Repositories\MagangSuratSelesaiRepository;
use App\Services\Magang\MagangCompletionEligibilityService;
use App\Services\Magang\MagangSuratSelesaiService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Surat Keterangan Selesai Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Surat Keterangan Selesai Magang';

    public string $description = 'Penerbitan surat digital bagi peserta yang telah menyelesaikan seluruh proses magang, penilaian akhir, dan seminar (bila mengikuti).';

    #[Url(as: 'noreg')]
    public string $registration_number = '';

    #[Url(as: 'nama')]
    public string $name = '';

    #[Url(as: 'institusi')]
    public string $campus_id = '';

    #[Url(as: 'prodi')]
    public string $study_program_id = '';

    #[Url(as: 'kelayakan')]
    public string $eligibility = '';

    #[Url(as: 'status_surat')]
    public string $letter_status = '';

    #[Url(as: 'tahun')]
    public string $year = '';

    #[Url(as: 'dari')]
    public string $date_from = '';

    #[Url(as: 'sampai')]
    public string $date_to = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangSuratSelesai::class);

        $this->sort = in_array($this->sort, ['registration_number', 'full_name'], true) ? $this->sort : 'registration_number';
        $this->direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $this->eligibility = in_array($this->eligibility, MagangSuratSelesaiRepository::ELIGIBILITY_FILTERS, true) ? $this->eligibility : '';
        $this->letter_status = in_array($this->letter_status, MagangSuratSelesaiRepository::LETTER_FILTERS, true) ? $this->letter_status : '';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['registration_number', 'name', 'campus_id', 'study_program_id', 'eligibility', 'letter_status', 'year', 'date_from', 'date_to'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Kartu ringkasan sebagai filter cepat.
     */
    public function applyCard(string $card): void
    {
        [$eligibility, $letter] = match ($card) {
            'waiting' => ['eligible', ''],
            'issued' => ['', 'issued'],
            'not_eligible' => ['not_eligible', ''],
            default => ['', ''],
        };

        $this->eligibility = $eligibility;
        $this->letter_status = $letter;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'registration_number', 'name', 'campus_id', 'study_program_id', 'eligibility', 'letter_status', 'year', 'date_from', 'date_to');
        $this->resetPage();
    }

    public function render(MagangSuratSelesaiService $service, MagangCompletionEligibilityService $eligibilityService)
    {
        return view('livewire.magang.surat-selesai.index', [
            'records' => $this->records(),
            'summary' => $service->summary(),
            'eligibilityService' => $eligibilityService,
            'campuses' => $service->campusOptions(),
            'studyPrograms' => $service->studyProgramOptions(),
            'years' => $service->yearOptions(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangSuratSelesaiService::class)->list($this->tableParams(array_filter([
            'registration_number' => trim($this->registration_number),
            'name' => trim($this->name),
            'campus_id' => $this->campus_id,
            'study_program_id' => $this->study_program_id,
            'eligibility' => $this->eligibility,
            'letter_status' => $this->letter_status,
            'year' => $this->year,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
        ], fn ($value) => $value !== '')));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
