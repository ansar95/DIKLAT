<?php

namespace App\Livewire\Magang\Penempatan;

use App\Actions\Magang\BulkAssignMagangPenempatanAction;
use App\Actions\Magang\SetMagangInternshipPeriodAction;
use App\DTOs\Magang\MagangPenempatanData;
use App\Http\Requests\Magang\BulkAssignMagangPenempatanRequest;
use App\Http\Requests\Magang\SetMagangInternshipPeriodRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangPenempatan;
use App\Repositories\MagangPenempatanRepository;
use App\Services\Magang\MagangPenempatanService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penempatan Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Penempatan Magang';

    public string $description = 'Penempatan periode magang, ruangan, dan Clinical Instructor (CI) untuk peserta yang telah menyelesaikan orientasi.';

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

    /** @var list<string> */
    public array $selected = [];

    public bool $showBulk = false;

    public string $bulk_start_date = '';

    public string $bulk_end_date = '';

    public string $bulk_ruangan_id = '';

    public string $bulk_ci_id = '';

    public string $bulk_notes = '';

    public bool $showInternship = false;

    public string $internship_start_date = '';

    public string $internship_end_date = '';

    public string $internship_note = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangPenempatan::class);

        $this->sort = in_array($this->sort, ['registration_number', 'full_name', 'internship_start_date'], true) ? $this->sort : 'registration_number';
        $this->direction = $this->direction === 'desc' ? 'desc' : 'asc';
        $this->status = in_array($this->status, MagangPenempatanRepository::STATUS_FILTERS, true) ? $this->status : '';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'ruangan_id', 'ci_id', 'date', 'period_number'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, MagangPenempatanRepository::STATUS_FILTERS, true) ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'campus_id', 'ruangan_id', 'ci_id', 'date', 'period_number');
        $this->resetPage();
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /**
     * @param  list<string>  $ids
     */
    public function togglePage(array $ids): void
    {
        $ids = array_values(array_filter(array_map('strval', $ids)));

        $this->selected = array_diff($ids, $this->selected) === []
            ? array_values(array_diff($this->selected, $ids))
            : array_values(array_unique(array_merge($this->selected, $ids)));
    }

    public function openBulk(): void
    {
        Gate::authorize('bulkAssign', MagangPenempatan::class);

        if ($this->selected === []) {
            $this->toastWarning('Pilih minimal satu peserta.');

            return;
        }

        $this->reset('bulk_start_date', 'bulk_end_date', 'bulk_ruangan_id', 'bulk_ci_id', 'bulk_notes');
        $this->resetValidation();
        $this->showBulk = true;
    }

    public function closeBulk(): void
    {
        $this->showBulk = false;
        $this->resetValidation();
    }

    /**
     * Keluarkan peserta yang tidak memenuhi syarat dari pilihan agar sisanya dapat diproses sekaligus.
     */
    public function removeFailed(MagangPenempatanService $service): void
    {
        $preview = $service->previewBulk($this->selected, $this->bulkData());
        $failed = collect($preview['failed'])->map(fn (array $item) => $item['peserta']->id)->all();

        $this->selected = array_values(array_diff($this->selected, $failed));
        $this->resetValidation();

        if ($this->selected === []) {
            $this->showBulk = false;
            $this->toastWarning('Tidak ada peserta yang memenuhi syarat untuk penempatan ini.');
        }
    }

    public function bulkAssign(BulkAssignMagangPenempatanAction $action): void
    {
        Gate::authorize('bulkAssign', MagangPenempatan::class);

        $this->resetValidation();

        $validated = $this->validateFormRequest(BulkAssignMagangPenempatanRequest::class, [
            'peserta_ids' => array_values($this->selected),
            'start_date' => $this->bulk_start_date,
            'end_date' => $this->bulk_end_date,
            'ruangan_id' => $this->bulk_ruangan_id,
            'ci_id' => $this->bulk_ci_id,
            'notes' => $this->bulk_notes,
        ]);

        $created = $action->execute($validated['peserta_ids'], MagangPenempatanData::fromArray($validated));

        $this->reset('selected', 'showBulk', 'bulk_start_date', 'bulk_end_date', 'bulk_ruangan_id', 'bulk_ci_id', 'bulk_notes');
        $this->toastSuccess('Penempatan berhasil ditetapkan untuk '.$created->count().' peserta.');
    }

    public function openInternship(?string $pesertaId = null): void
    {
        Gate::authorize('create', MagangPenempatan::class);

        if ($pesertaId !== null) {
            $this->selected = [$pesertaId];
        }

        if ($this->selected === []) {
            $this->toastWarning('Pilih minimal satu peserta.');

            return;
        }

        $this->reset('internship_start_date', 'internship_end_date', 'internship_note');
        $this->resetValidation();
        $this->showInternship = true;
    }

    public function closeInternship(): void
    {
        $this->showInternship = false;
        $this->resetValidation();
    }

    public function saveInternship(SetMagangInternshipPeriodAction $action): void
    {
        Gate::authorize('create', MagangPenempatan::class);

        $this->resetValidation();

        $validated = $this->validateFormRequest(SetMagangInternshipPeriodRequest::class, [
            'peserta_ids' => array_values($this->selected),
            'internship_start_date' => $this->internship_start_date,
            'internship_end_date' => $this->internship_end_date,
            'note' => $this->internship_note,
        ]);

        $count = $action->execute(
            $validated['peserta_ids'],
            $validated['internship_start_date'],
            $validated['internship_end_date'],
            $validated['note'] ?? null,
        );

        $this->reset('showInternship', 'internship_start_date', 'internship_end_date', 'internship_note');
        $this->toastSuccess('Masa magang ditetapkan untuk '.$count.' peserta.');
    }

    public function render(MagangPenempatanService $service)
    {
        $bulkPreview = null;

        if ($this->showBulk && $this->bulk_start_date !== '' && $this->bulk_end_date !== '') {
            $bulkPreview = $service->previewBulk($this->selected, $this->bulkData());
        }

        return view('livewire.magang.penempatan.index', [
            'records' => $this->records(),
            'summary' => $service->summary(),
            'campuses' => $service->campusOptions(),
            'rooms' => $service->roomOptions(),
            'instructors' => $service->instructorOptions(),
            'maxPeriod' => max(1, $service->maxPeriodNumber()),
            'selectedPeserta' => ($this->showBulk || $this->showInternship) ? $service->pesertaForBulk($this->selected) : collect(),
            'bulkPreview' => $bulkPreview,
            'statusFilters' => [
                'unplaced' => 'Belum Ditempatkan',
                'placed' => 'Sudah Memiliki Penempatan',
                'scheduled' => 'Terjadwal',
                'active' => 'Aktif',
                'completed' => 'Selesai',
                'no_next' => 'Belum Ada Periode Berikutnya',
            ],
            'canCreate' => Gate::allows('create', MagangPenempatan::class),
            'canBulk' => Gate::allows('bulkAssign', MagangPenempatan::class),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function bulkData(): MagangPenempatanData
    {
        return MagangPenempatanData::fromArray([
            'start_date' => $this->bulk_start_date,
            'end_date' => $this->bulk_end_date,
            'ruangan_id' => $this->bulk_ruangan_id,
            'ci_id' => $this->bulk_ci_id,
            'notes' => $this->bulk_notes,
        ]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangPenempatanService::class)->list($this->tableParams(array_filter([
            'campus_id' => $this->campus_id,
            'ruangan_id' => $this->ruangan_id,
            'ci_id' => $this->ci_id,
            'date' => $this->date,
            'period_number' => $this->period_number,
        ], fn ($value) => $value !== '')));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
