<?php

namespace App\Livewire\Magang\Seminar;

use App\Actions\Magang\AddMagangSeminarPesertaAction;
use App\Http\Requests\Magang\AddMagangSeminarPesertaRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Repositories\MagangSeminarRepository;
use App\Services\Magang\MagangPenempatanService;
use App\Services\Magang\MagangSeminarJadwalService;
use App\Services\Magang\MagangSeminarService;
use App\Support\Enums\MagangSeminarJadwalStatus;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dasbor Seminar Magang (opsional): daftar pilihan/pengajuan peserta, peserta siap dijadwalkan, dan jadwal seminar.
 */
#[Layout('components.layouts.app')]
#[Title('Seminar Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public const VIEWS = ['pengajuan', 'siap', 'jadwal'];

    public string $title = 'Seminar Magang';

    public string $description = 'Seminar bersifat opsional setelah Penilaian Akhir: pilihan peserta, verifikasi pengajuan, jadwal, kehadiran, dan penyelesaian.';

    #[Url(as: 'tampilan')]
    public string $view = 'pengajuan';

    #[Url(as: 'institusi')]
    public string $campus_id = '';

    #[Url(as: 'prodi')]
    public string $study_program_id = '';

    #[Url(as: 'periode')]
    public string $period_number = '';

    #[Url(as: 'tanggal')]
    public string $date = '';

    #[Url(as: 'status_jadwal')]
    public string $jadwal_status = '';

    #[Url(as: 'dari')]
    public string $date_from = '';

    #[Url(as: 'sampai')]
    public string $date_to = '';

    /** @var list<string> */
    public array $readySelected = [];

    public bool $showAssign = false;

    public string $assignTargetId = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangSeminarPengajuan::class);

        $this->view = in_array($this->view, self::VIEWS, true) ? $this->view : 'pengajuan';
        $this->status = in_array($this->status, MagangSeminarRepository::statusFilters(), true) ? $this->status : '';
        $this->jadwal_status = MagangSeminarJadwalStatus::tryFrom($this->jadwal_status) ? $this->jadwal_status : '';
        $this->sort = in_array($this->sort, ['registration_number', 'full_name', 'code', 'date', 'location', 'status'], true) ? $this->sort : 'registration_number';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'study_program_id', 'period_number', 'date', 'jadwal_status', 'date_from', 'date_to'], true)) {
            $this->resetPage();
            $this->resetPage('jadwalPage');
        }

        if ($property === 'search') {
            $this->resetPage('siapPage');
            $this->resetPage('jadwalPage');
        }
    }

    public function setView(string $view): void
    {
        $this->view = in_array($view, self::VIEWS, true) ? $view : 'pengajuan';
        $this->sort = $this->view === 'jadwal' ? 'date' : 'registration_number';
        $this->direction = 'desc';
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, MagangSeminarRepository::statusFilters(), true) && $this->status !== $status ? $status : '';
        $this->view = 'pengajuan';
        $this->sort = 'registration_number';
        $this->resetPage();
    }

    public function setJadwalStatus(string $status): void
    {
        $this->jadwal_status = MagangSeminarJadwalStatus::tryFrom($status) ? $status : '';
        $this->resetPage('jadwalPage');
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'campus_id', 'study_program_id', 'period_number', 'date', 'jadwal_status', 'date_from', 'date_to');
        $this->resetPage();
        $this->resetPage('siapPage');
        $this->resetPage('jadwalPage');
    }

    public function openAssign(?string $pesertaId = null): void
    {
        Gate::authorize('schedule', MagangSeminarJadwal::class);

        if ($pesertaId !== null) {
            $this->readySelected = [$pesertaId];
        }

        if ($this->readySelected === []) {
            $this->toastWarning('Pilih minimal satu peserta.');

            return;
        }

        $this->assignTargetId = '';
        $this->resetValidation();
        $this->showAssign = true;
    }

    public function closeAssign(): void
    {
        $this->showAssign = false;
        $this->assignTargetId = '';
        $this->resetValidation();
    }

    /**
     * Penjadwalan massal: semua peserta terpilih berhasil ditambahkan atau tidak sama sekali.
     */
    public function assign(AddMagangSeminarPesertaAction $action): void
    {
        Gate::authorize('schedule', MagangSeminarJadwal::class);

        $this->resetValidation();

        if ($this->assignTargetId === '') {
            $this->addError('assignTargetId', 'Pilih jadwal seminar tujuan.');

            return;
        }

        $validated = $this->validateFormRequest(AddMagangSeminarPesertaRequest::class, ['peserta_ids' => array_values($this->readySelected)]);
        $count = $action->execute($this->assignTargetId, $validated['peserta_ids']);
        $target = $this->assignTargetId;

        $this->reset('readySelected', 'showAssign', 'assignTargetId');
        $this->toastSuccess($count.' peserta ditambahkan ke jadwal seminar.');
        $this->redirect(route('magang.seminar.jadwal.show', $target), navigate: true);
    }

    public function render(MagangSeminarService $service, MagangSeminarJadwalService $jadwalService, MagangPenempatanService $placements)
    {
        $jadwalFilters = array_filter(['date_from' => $this->date_from, 'date_to' => $this->date_to], fn ($value) => $value !== '');
        $jadwalCounts = $jadwalService->statusCounts(array_merge($jadwalFilters, ['search' => $this->search]));

        return view('livewire.magang.seminar.index', [
            'records' => $this->view === 'pengajuan' ? $this->records() : null,
            'readyPeserta' => $this->view === 'siap'
                ? $jadwalService->readyPeserta(['search' => $this->search, 'per_page' => $this->perPage, 'page_name' => 'siapPage'])
                : null,
            'jadwals' => $this->view === 'jadwal'
                ? $jadwalService->list([
                    'filters' => $jadwalFilters,
                    'search' => $this->search,
                    'status' => $this->jadwal_status,
                    'sort' => in_array($this->sort, ['code', 'date', 'location', 'status'], true) ? $this->sort : 'date',
                    'direction' => $this->direction,
                    'per_page' => $this->perPage,
                    'page_name' => 'jadwalPage',
                ])
                : null,
            'summary' => $service->summary(),
            'service' => $service,
            'jadwalCounts' => $jadwalCounts,
            'jadwalTotal' => (int) $jadwalCounts->sum(),
            'jadwalStatuses' => MagangSeminarJadwalStatus::cases(),
            'statusOptions' => array_merge(
                [MagangSeminarRepository::FILTER_NOT_CHOSEN => 'Belum Memilih', MagangSeminarRepository::FILTER_READY_LETTER => 'Siap Surat Keterangan Selesai'],
                collect(MagangSeminarStatus::cases())->mapWithKeys(fn (MagangSeminarStatus $s) => [$s->value => $s->label()])->all(),
            ),
            'campuses' => $placements->campusOptions(),
            'studyPrograms' => $service->studyProgramOptions(),
            'maxPeriod' => max(1, $placements->maxPeriodNumber()),
            'canSchedule' => Gate::allows('schedule', MagangSeminarJadwal::class),
            'canCreateSchedule' => Gate::allows('create', MagangSeminarJadwal::class),
            'assignOptions' => $this->showAssign ? $jadwalService->activeOptions() : collect(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangSeminarService::class)->list($this->tableParams($this->pengajuanFilters()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function pengajuanFilters(): array
    {
        return array_filter([
            'campus_id' => $this->campus_id,
            'study_program_id' => $this->study_program_id,
            'period_number' => $this->period_number,
            'date' => $this->date,
        ], fn ($value) => $value !== '');
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
