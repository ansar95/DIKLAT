<?php

namespace App\Livewire\LoginLogs;

use App\Exports\LoginLogsExport;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\LoginLog;
use App\Services\Auth\LoginLogService;
use App\Support\Enums\LoginLogStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('components.layouts.app')]
#[Title('Log Login')]
class Index extends Component
{
    use AuthorizesRequests;
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Log Login';

    public string $description = 'Riwayat login dan logout petugas.';

    #[Url]
    public string $date_from = '';

    #[Url]
    public string $date_to = '';

    public function mount(): void
    {
        $this->authorize('viewAny', LoginLog::class);
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function render(LoginLogService $loginLogService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = LoginLog::query()->with('user')->find($this->detailId);
        }

        return view('livewire.login-logs.index', [
            'records' => $loginLogService->list($this->tableParams([
                'status' => $this->status ?: null,
                'date_from' => $this->date_from ?: null,
                'date_to' => $this->date_to ?: null,
            ])),
            'detail' => $detail,
            'statusOptions' => LoginLogStatus::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(LoginLogService::class)->list($this->tableParams([
            'status' => $this->status ?: null,
            'date_from' => $this->date_from ?: null,
            'date_to' => $this->date_to ?: null,
        ]));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function exportExcel(): BinaryFileResponse
    {
        $this->authorize('export', LoginLog::class);

        $filename = 'log-login-'.now()->format('Y-m-d-His').'.xlsx';

        return Excel::download(new LoginLogsExport([
            'search' => $this->search,
            'filters' => [
                'status' => $this->status ?: null,
                'date_from' => $this->date_from ?: null,
                'date_to' => $this->date_to ?: null,
            ],
        ]), $filename);
    }
}
