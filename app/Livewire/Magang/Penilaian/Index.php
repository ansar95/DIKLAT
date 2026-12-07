<?php

namespace App\Livewire\Magang\Penilaian;

use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Repositories\MagangPenilaianAkhirRepository;
use App\Services\Magang\MagangPenempatanService;
use App\Services\Magang\MagangPenilaianAkhirService;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penilaian Akhir Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Penilaian Akhir Magang';

    public string $description = 'Rekap hasil pemantauan seluruh periode penempatan sebagai dasar tahap Seminar atau Surat Keterangan Selesai.';

    #[Url(as: 'institusi')]
    public string $campus_id = '';

    #[Url(as: 'prodi')]
    public string $study_program_id = '';

    #[Url(as: 'periode')]
    public string $period_number = '';

    #[Url(as: 'tanggal')]
    public string $date = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangPenilaianAkhir::class);

        $this->sort = in_array($this->sort, ['registration_number', 'full_name'], true) ? $this->sort : 'registration_number';
        $this->direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $this->status = in_array($this->status, MagangPenilaianAkhirRepository::STATUS_FILTERS, true) ? $this->status : '';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'study_program_id', 'period_number', 'date'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, MagangPenilaianAkhirRepository::STATUS_FILTERS, true) && $this->status !== $status ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'campus_id', 'study_program_id', 'period_number', 'date');
        $this->resetPage();
    }

    public function render(MagangPenilaianAkhirService $service, MagangPenempatanService $placements)
    {
        return view('livewire.magang.penilaian.index', [
            'records' => $this->records(),
            'summary' => $service->summary(),
            'service' => $service,
            'campuses' => $placements->campusOptions(),
            'studyPrograms' => $service->studyProgramOptions(),
            'maxPeriod' => max(1, $placements->maxPeriodNumber()),
            'statusFilters' => collect(MagangPenilaianAkhirStatus::cases())->mapWithKeys(fn (MagangPenilaianAkhirStatus $s) => [$s->value => $s->label()])->all(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangPenilaianAkhirService::class)->list($this->tableParams(array_filter([
            'campus_id' => $this->campus_id,
            'study_program_id' => $this->study_program_id,
            'period_number' => $this->period_number,
            'date' => $this->date,
        ], fn ($value) => $value !== '')));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
