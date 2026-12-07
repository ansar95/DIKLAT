<?php

namespace App\Livewire\Completion;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\ActivityCompletion;
use App\Services\Completion\ActivityCompletionService;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Kegiatan Saya')]
class MyActivities extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Kegiatan Saya';

    public string $description = 'Konfirmasi penyelesaian kegiatan setelah surat izin terbit dan unduh Surat Keterangan Selesai.';

    public function mount(): void
    {
        Gate::authorize('create', ActivityCompletion::class);

        $this->sort = 'updated_at';
        $this->direction = 'desc';
    }

    public function render(ActivityCompletionService $service)
    {
        $filters = ['owned_by_user_id' => Auth::id()];

        return view('livewire.completion.my-activities', [
            'records' => $service->list($this->tableParams($filters)),
            'counts' => $service->statusCounts($filters),
            'statuses' => ApplicationStatus::completionMenuStatuses(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ActivityCompletionService::class)->list($this->tableParams(['owned_by_user_id' => Auth::id()]));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}
}
