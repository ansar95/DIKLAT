<?php

namespace App\Livewire\Magang\Tarif;

use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangTagihan;
use App\Models\Master\Campus;
use App\Repositories\MagangTagihanRepository;
use App\Services\Magang\MagangTariffService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penetapan Tarif Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Penetapan Tarif';

    public string $description = 'Tetapkan tarif dan terbitkan invoice untuk peserta magang yang lolos verifikasi.';

    #[Url(as: 'tarif')]
    public string $tariffStatus = MagangTagihanRepository::TARIFF_PENDING;

    #[Url]
    public string $campus_id = '';

    public function mount(): void
    {
        Gate::authorize('viewTariff', MagangTagihan::class);

        $this->sort = 'verified_at';
        $this->direction = 'desc';
    }

    public function updating(string $property): void
    {
        if ($property === 'campus_id') {
            $this->resetPage();
        }
    }

    public function setTariffStatus(string $status): void
    {
        $this->tariffStatus = in_array($status, [MagangTagihanRepository::TARIFF_PENDING, MagangTagihanRepository::TARIFF_DETERMINED], true) ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'campus_id');
        $this->resetPage();
    }

    public function render(MagangTariffService $service)
    {
        return view('livewire.magang.tarif.index', [
            'records' => $this->records(),
            'counts' => $service->counts(array_filter(['campus_id' => $this->campus_id, 'search' => $this->search])),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
            'canManageMaster' => (bool) auth()->user()?->hasEffectivePermission('master_data.view'),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangTariffService::class)->list($this->tableParams(array_filter([
            'campus_id' => $this->campus_id,
            'tariff_status' => $this->tariffStatus,
        ])));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
