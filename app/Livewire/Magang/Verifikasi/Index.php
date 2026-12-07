<?php

namespace App\Livewire\Magang\Verifikasi;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\Campus;
use App\Services\Magang\MagangVerificationService;
use App\Support\Enums\MagangPesertaStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Verifikasi Pendaftaran Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Verifikasi Pendaftaran';

    public string $description = 'Verifikasi data dan dokumen persyaratan peserta magang.';

    #[Url]
    public string $campus_id = '';

    #[Url(as: 'dari')]
    public string $date_from = '';

    #[Url(as: 'sampai')]
    public string $date_to = '';

    public function mount(): void
    {
        Gate::authorize('viewVerification', MagangPeserta::class);

        $this->sort = 'submitted_at';
        $this->direction = 'desc';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'date_from', 'date_to'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = MagangPesertaStatus::tryFrom($status) ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'campus_id', 'date_from', 'date_to');
        $this->resetPage();
    }

    public function render(MagangVerificationService $service)
    {
        $filters = $this->filters();
        $counts = $service->statusCounts(array_merge($filters, ['search' => $this->search]));

        return view('livewire.magang.verifikasi.index', [
            'records' => $service->list($this->tableParams($filters)),
            'counts' => $counts,
            'totalCount' => collect(MagangPesertaStatus::verificationStatuses())->sum(fn ($item) => (int) ($counts[$item->value] ?? 0)),
            'statuses' => MagangPesertaStatus::verificationStatuses(),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangVerificationService::class)->list($this->tableParams($this->filters()));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    /**
     * @return array<string, mixed>
     */
    protected function filters(): array
    {
        return array_filter([
            'campus_id' => $this->campus_id,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'statuses' => array_map(fn ($item) => $item->value, MagangPesertaStatus::verificationStatuses()),
        ], fn ($value) => $value !== '' && $value !== []);
    }
}
