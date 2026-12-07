<?php

namespace App\Livewire\Magang\Peserta;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Services\Magang\MagangPesertaService;
use App\Services\Magang\MagangSuratMasukService;
use App\Support\Enums\MagangPesertaStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Peserta Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Peserta Magang';

    public string $description = 'Daftar mahasiswa magang yang terdaftar melalui surat masuk institusi.';

    #[Url]
    public string $campus_id = '';

    #[Url(as: 'jenjang')]
    public string $education_level_id = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MagangPeserta::class);

        $this->sort = 'registration_number';
        $this->direction = 'desc';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'education_level_id'], true)) {
            $this->resetPage();
        }
    }

    public function render(MagangPesertaService $service)
    {
        $filters = $this->filters();

        return view('livewire.magang.peserta.index', [
            'records' => $service->list($this->tableParams($filters)),
            'counts' => $service->statusCounts($filters),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
            'educationLevels' => EducationLevel::query()->orderBy('sort_order')->get(['id', 'name']),
            'statuses' => MagangPesertaStatus::cases(),
            'cardStatuses' => MagangPesertaStatus::verificationStatuses(),
            'requiredCount' => app(MagangSuratMasukService::class)->requirements()->where('is_required', true)->count(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangPesertaService::class)->list($this->tableParams($this->filters()));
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
            'education_level_id' => $this->education_level_id,
        ], fn (string $value) => $value !== '');
    }
}
