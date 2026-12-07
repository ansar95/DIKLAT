<?php

namespace App\Livewire\Completion;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\ActivityCompletion;
use App\Models\Master\Service;
use App\Services\Completion\ActivityCompletionService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penyelesaian Kegiatan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Penyelesaian Kegiatan';

    public string $description = 'Pantau dan verifikasi konfirmasi selesai kegiatan penelitian dan pengambilan data.';

    #[Url]
    public string $type = '';

    #[Url]
    public string $service_id = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', ActivityCompletion::class);

        $this->sort = 'updated_at';
        $this->direction = 'desc';
        $this->applyRoutePresets();
    }

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function updatingServiceId(): void
    {
        $this->resetPage();
    }

    public function render(ActivityCompletionService $service)
    {
        $filters = $this->filters();

        return view('livewire.completion.index', [
            'records' => $service->list($this->listParams()),
            'counts' => $service->statusCounts($filters),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'statuses' => ApplicationStatus::completionMenuStatuses(),
            'types' => ApplicationType::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ActivityCompletionService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        return array_filter([
            'type' => $this->type,
            'service_id' => $this->service_id,
        ], fn (string $value) => $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return $this->tableParams($this->filters());
    }

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        $statusMap = [
            'completion.awaiting-confirmation' => ApplicationStatus::AwaitingCompletionConfirmation->value,
            'completion.awaiting-verification' => ApplicationStatus::AwaitingCompletionVerification->value,
            'completion.revision' => ApplicationStatus::CompletionRevisionRequired->value,
            'completion.completed' => ApplicationStatus::Completed->value,
            'completion.rejected' => ApplicationStatus::CompletionRejected->value,
        ];

        if (isset($statusMap[$name])) {
            $this->status = $statusMap[$name];
        }

        $this->title = match ($name) {
            'completion.awaiting-confirmation' => 'Menunggu Konfirmasi Selesai',
            'completion.awaiting-verification' => 'Menunggu Verifikasi Penyelesaian',
            'completion.revision' => 'Perlu Revisi Penyelesaian',
            'completion.completed' => 'Kegiatan Selesai',
            'completion.rejected' => 'Penyelesaian Ditolak',
            default => 'Penyelesaian Kegiatan',
        };

        $this->description = match ($name) {
            'completion.awaiting-confirmation' => 'Surat izin telah terbit; menunggu pemohon mengonfirmasi bahwa kegiatan telah selesai.',
            'completion.awaiting-verification' => 'Konfirmasi selesai kegiatan yang perlu diperiksa dan diverifikasi.',
            'completion.revision' => 'Konfirmasi yang dikembalikan kepada pemohon untuk diperbaiki.',
            'completion.completed' => 'Kegiatan yang telah diverifikasi dan Surat Keterangan Selesai telah diterbitkan.',
            'completion.rejected' => 'Konfirmasi selesai kegiatan yang ditolak.',
            default => 'Pantau dan verifikasi konfirmasi selesai kegiatan penelitian dan pengambilan data.',
        };
    }
}
