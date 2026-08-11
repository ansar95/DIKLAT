<?php

namespace App\Livewire\Approvals;

use App\Exports\ApprovalsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Master\Service;
use App\Services\Approval\ApprovalService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Persetujuan & Surat Izin')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Persetujuan & Surat Izin';

    public string $description = 'Persetujuan akhir dan penerbitan surat izin.';

    #[Url]
    public string $type = '';

    #[Url]
    public string $service_id = '';

    public string $queue = '';

    public function mount(): void
    {
        $this->sort = 'submitted_at';
        $this->direction = 'asc';
        $this->applyRoutePresets();
    }

    public function render(ApprovalService $service)
    {
        return view('livewire.approvals.index', [
            'records' => $service->list($this->listParams()),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'types' => ApplicationType::cases(),
            'statusOptions' => collect(ApplicationStatus::approvalMenuStatuses())
                ->map(fn (ApplicationStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->all(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ApprovalService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function exportExcel()
    {
        return Excel::download(
            new ApprovalsExport($this->listParams()),
            'persetujuan-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportCsv()
    {
        return Excel::download(
            new ApprovalsExport($this->listParams()),
            'persetujuan-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    public function exportPdf()
    {
        $records = app(ApprovalService::class)->forExport($this->listParams());

        $pdf = Pdf::loadView('exports.approvals-pdf', [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'persetujuan-'.now()->format('Ymd-His').'.pdf',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return $this->tableParams([
            'type' => $this->type,
            'service_id' => $this->service_id,
            'queue' => $this->queue,
        ]);
    }

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        $this->queue = match ($name) {
            'approvals.awaiting' => 'awaiting',
            'approvals.approved', 'approvals.issued' => 'issued',
            'approvals.rejected' => 'rejected',
            default => '',
        };

        if ($this->queue === 'awaiting') {
            $this->status = ApplicationStatus::AwaitingApproval->value;
        } elseif ($this->queue === 'issued') {
            $this->status = ApplicationStatus::Completed->value;
        } elseif ($this->queue === 'rejected') {
            $this->status = ApplicationStatus::Rejected->value;
        }

        $this->title = match ($name) {
            'approvals.awaiting' => 'Menunggu Persetujuan',
            'approvals.approved' => 'Disetujui',
            'approvals.rejected' => 'Ditolak',
            'approvals.issued' => 'Surat Terbit',
            default => 'Persetujuan & Surat Izin',
        };

        $this->description = match ($name) {
            'approvals.awaiting' => 'Antrean permohonan yang menunggu persetujuan akhir.',
            'approvals.approved' => 'Permohonan yang telah disetujui.',
            'approvals.rejected' => 'Permohonan yang ditolak pada tahap persetujuan.',
            'approvals.issued' => 'Permohonan yang surat izinnya telah diterbitkan.',
            default => 'Persetujuan akhir dan penerbitan surat izin.',
        };
    }
}
