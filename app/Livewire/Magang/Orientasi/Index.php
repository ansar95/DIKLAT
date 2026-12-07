<?php

namespace App\Livewire\Magang\Orientasi;

use App\Actions\Magang\AddMagangOrientasiPesertaAction;
use App\Http\Requests\Magang\AddMagangOrientasiPesertaRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangOrientasi;
use App\Services\Magang\MagangOrientasiService;
use App\Support\Enums\MagangOrientasiStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Orientasi Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public const VIEWS = ['jadwal', 'siap', 'kalender'];

    public string $title = 'Orientasi Magang';

    public string $description = 'Jadwal dan pelaksanaan orientasi peserta magang yang telah lunas.';

    #[Url(as: 'tampilan')]
    public string $view = 'jadwal';

    #[Url(as: 'dari')]
    public string $date_from = '';

    #[Url(as: 'sampai')]
    public string $date_to = '';

    #[Url(as: 'bulan')]
    public string $month = '';

    /** @var list<string> */
    public array $readySelected = [];

    public bool $showAssign = false;

    public string $assignTargetId = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangOrientasi::class);

        $this->view = in_array($this->view, self::VIEWS, true) ? $this->view : 'jadwal';
        $this->sort = in_array($this->sort, ['code', 'date', 'location', 'status'], true) ? $this->sort : 'date';
        $this->month = $this->validMonth($this->month);
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['date_from', 'date_to'], true)) {
            $this->resetPage();
        }

        if ($property === 'search') {
            $this->resetPage('siapPage');
        }
    }

    public function setView(string $view): void
    {
        $this->view = in_array($view, self::VIEWS, true) ? $view : 'jadwal';
    }

    public function setStatus(string $status): void
    {
        $this->status = MagangOrientasiStatus::tryFrom($status) ? $status : '';
        $this->view = 'jadwal';
        $this->resetPage();
    }

    public function showToday(): void
    {
        $this->date_from = $this->date_to = Carbon::today()->toDateString();
        $this->status = '';
        $this->view = 'jadwal';
        $this->resetPage();
    }

    public function showUpcoming(): void
    {
        $this->date_from = Carbon::tomorrow()->toDateString();
        $this->date_to = '';
        $this->status = '';
        $this->sort = 'date';
        $this->direction = 'asc';
        $this->view = 'jadwal';
        $this->resetPage();
    }

    public function changeMonth(int $offset): void
    {
        $this->month = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->addMonthsNoOverflow($offset)->format('Y-m');
    }

    public function openAssign(?string $pesertaId = null): void
    {
        Gate::authorize('schedule', MagangOrientasi::class);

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

    public function assign(AddMagangOrientasiPesertaAction $action): void
    {
        Gate::authorize('schedule', MagangOrientasi::class);

        $this->resetValidation();

        if ($this->assignTargetId === '') {
            $this->addError('assignTargetId', 'Pilih jadwal orientasi tujuan.');

            return;
        }

        $validated = $this->validateFormRequest(AddMagangOrientasiPesertaRequest::class, ['peserta_ids' => array_values($this->readySelected)]);
        $count = $action->execute($this->assignTargetId, $validated['peserta_ids']);
        $target = $this->assignTargetId;

        $this->reset('readySelected', 'showAssign', 'assignTargetId');
        $this->toastSuccess($count.' peserta ditambahkan ke jadwal orientasi.');
        $this->redirect(route('magang.orientasi.show', $target), navigate: true);
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'date_from', 'date_to', 'status');
        $this->resetPage();
        $this->resetPage('siapPage');
    }

    public function render(MagangOrientasiService $service)
    {
        $counts = $service->statusCounts(array_merge($this->filters(), ['search' => $this->search]));
        $month = Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfDay();

        return view('livewire.magang.orientasi.index', [
            'records' => $this->view === 'jadwal' ? $this->records() : null,
            'readyPeserta' => $this->view === 'siap'
                ? $service->readyPeserta(['search' => $this->search, 'per_page' => $this->perPage, 'page_name' => 'siapPage'])
                : null,
            'calendarWeeks' => $this->view === 'kalender' ? $this->calendarWeeks($month, $service->calendar($month)) : [],
            'monthLabel' => $month->translatedFormat('F Y'),
            'counts' => $counts,
            'totalCount' => (int) $counts->sum(),
            'summary' => $service->summary(),
            'statuses' => MagangOrientasiStatus::cases(),
            'canCreate' => Gate::allows('create', MagangOrientasi::class),
            'canSchedule' => Gate::allows('schedule', MagangOrientasi::class),
            'assignOptions' => $this->showAssign ? $service->activeOptions() : collect(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangOrientasiService::class)->list($this->tableParams($this->filters()));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    /**
     * @return array<string, mixed>
     */
    protected function filters(): array
    {
        return array_filter([
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
        ], fn ($value) => $value !== '');
    }

    /**
     * Grid kalender Senin–Minggu untuk satu bulan.
     *
     * @return list<list<array{date: Carbon, inMonth: bool, isToday: bool, items: Collection}>>
     */
    protected function calendarWeeks(Carbon $month, $events): array
    {
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $weeks = [];
        $week = [];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $week[] = [
                'date' => $day->copy(),
                'inMonth' => $day->month === $month->month,
                'isToday' => $day->isToday(),
                'items' => $events->get($day->format('Y-m-d'), collect()),
            ];

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        return $weeks;
    }

    protected function validMonth(string $value): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) ? $value : Carbon::today()->format('Y-m');
    }
}
