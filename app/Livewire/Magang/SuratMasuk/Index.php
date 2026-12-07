<?php

namespace App\Livewire\Magang\SuratMasuk;

use App\Actions\Magang\DeleteMagangSuratMasukAction;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Master\Campus;
use App\Services\Magang\MagangSuratMasukService;
use App\Support\Enums\MagangSuratMasukStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Surat Masuk Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Surat Masuk Magang';

    public string $description = 'Daftar surat masuk dari institusi beserta jumlah mahasiswa yang diajukan untuk magang.';

    #[Url]
    public string $campus_id = '';

    #[Url(as: 'dari')]
    public string $date_from = '';

    #[Url(as: 'sampai')]
    public string $date_to = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangSuratMasuk::class);

        $this->sort = 'received_date';
        $this->direction = 'desc';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'date_from', 'date_to'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'campus_id', 'date_from', 'date_to']);
        $this->resetPage();
    }

    public function delete(DeleteMagangSuratMasukAction $action): void
    {
        if (! $this->deletingId) {
            return;
        }

        $record = MagangSuratMasuk::query()->findOrFail($this->deletingId);
        Gate::authorize('delete', $record);

        $action->execute($record->id);

        $this->closePanels();
        $this->toastSuccess('Surat masuk berhasil dihapus.');
    }

    public function render(MagangSuratMasukService $service)
    {
        return view('livewire.magang.surat-masuk.index', [
            'records' => $service->list($this->tableParams($this->filters())),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => MagangSuratMasukStatus::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangSuratMasukService::class)->list($this->tableParams($this->filters()));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        return array_filter([
            'campus_id' => $this->campus_id,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
        ], fn (string $value) => $value !== '');
    }
}
