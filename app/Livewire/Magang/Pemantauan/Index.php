<?php

namespace App\Livewire\Magang\Pemantauan;

use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangLembarPemantauan;
use App\Repositories\MagangPemantauanRepository;
use App\Services\Magang\MagangPemantauanService;
use App\Services\Magang\MagangPenempatanService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Lembar Pemantauan Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Lembar Pemantauan Magang';

    public string $description = 'Monitoring harian peserta magang per periode penempatan oleh Clinical Instructor (CI).';

    #[Url(as: 'institusi')]
    public string $campus_id = '';

    #[Url(as: 'ruangan')]
    public string $ruangan_id = '';

    #[Url(as: 'ci')]
    public string $ci_id = '';

    #[Url(as: 'tanggal')]
    public string $date = '';

    #[Url(as: 'periode')]
    public string $period_number = '';

    public bool $showRecord = false;

    public string $record_search = '';

    public string $record_peserta_id = '';

    public string $record_date = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangLembarPemantauan::class);

        $this->sort = in_array($this->sort, ['start_date', 'end_date', 'period_number'], true) ? $this->sort : 'start_date';
        $this->direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $this->status = in_array($this->status, MagangPemantauanRepository::STATUS_FILTERS, true) ? $this->status : '';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'ruangan_id', 'ci_id', 'date', 'period_number'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, MagangPemantauanRepository::STATUS_FILTERS, true) && $this->status !== $status ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'campus_id', 'ruangan_id', 'ci_id', 'date', 'period_number');
        $this->resetPage();
    }

    public function openRecord(): void
    {
        $this->reset('record_search', 'record_peserta_id');
        $this->record_date = Carbon::today()->toDateString();
        $this->resetValidation();
        $this->showRecord = true;
    }

    public function closeRecord(): void
    {
        $this->showRecord = false;
        $this->resetValidation();
    }

    public function selectPeserta(string $pesertaId): void
    {
        $this->record_peserta_id = $pesertaId;
        $this->resetValidation();
    }

    /**
     * Tentukan periode penempatan dari tanggal monitoring lalu buka lembar periode tersebut dengan form terisi tanggal.
     */
    public function goRecord(MagangPemantauanService $service)
    {
        $this->resetValidation();

        if ($this->record_peserta_id === '') {
            $this->addError('record_peserta_id', 'Pilih peserta terlebih dahulu.');

            return null;
        }

        if ($this->record_date === '') {
            $this->addError('record_date', 'Tanggal pemantauan wajib diisi.');

            return null;
        }

        try {
            $penempatan = $service->resolvePlacementForDate($this->record_peserta_id, $this->record_date, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('record_date', collect($e->errors())->flatten()->first());

            return null;
        }

        return $this->redirectRoute('magang.pemantauan.show', ['penempatan' => $penempatan->id, 'catat' => $this->record_date], navigate: true);
    }

    public function render(MagangPemantauanService $service, MagangPenempatanService $placements)
    {
        $user = auth()->user();

        return view('livewire.magang.pemantauan.index', [
            'records' => $this->records(),
            'summary' => $service->summary($user),
            'campuses' => $placements->campusOptions(),
            'rooms' => $placements->roomOptions(),
            'instructors' => $placements->instructorOptions(),
            'maxPeriod' => max(1, $placements->maxPeriodNumber()),
            'statusFilters' => [
                'not_assessed' => 'Belum Dinilai',
                'in_progress' => 'Dalam Proses',
                'completed' => 'Selesai',
                'follow_up' => 'Perlu Tindak Lanjut',
            ],
            'scoped' => ! $service->canViewAll($user),
            'pesertaOptions' => $this->showRecord ? $service->searchPeserta($this->record_search, $user) : collect(),
            'canRecord' => $user->hasEffectivePermission('magang_monitoring.create'),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangPemantauanService::class)->list($this->tableParams(array_filter([
            'campus_id' => $this->campus_id,
            'ruangan_id' => $this->ruangan_id,
            'ci_id' => $this->ci_id,
            'date' => $this->date,
            'period_number' => $this->period_number,
        ], fn ($value) => $value !== '')), auth()->user());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
