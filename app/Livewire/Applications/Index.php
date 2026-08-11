<?php

namespace App\Livewire\Applications;

use App\Actions\Application\DeleteApplicationAction;
use App\Exports\ApplicationsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Master\HospitalUnit;
use App\Models\Master\Service;
use App\Services\Application\ApplicationService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Pengajuan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Semua Pengajuan';

    public string $description = 'Kelola seluruh pengajuan izin penelitian dan pengambilan data.';

    #[Url]
    public string $type = '';

    #[Url]
    public string $service_id = '';

    #[Url]
    public string $hospital_unit_id = '';

    public function mount(): void
    {
        $this->applyRoutePresets();
    }

    public function render(ApplicationService $service)
    {
        return view('livewire.applications.index', [
            'records' => $service->list($this->listParams()),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name', 'code']),
            'hospitalUnits' => HospitalUnit::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'statuses' => ApplicationStatus::menuStatuses(),
            'types' => ApplicationType::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ApplicationService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function updatingServiceId(): void
    {
        $this->resetPage();
    }

    public function updatingHospitalUnitId(): void
    {
        $this->resetPage();
    }

    public function delete(DeleteApplicationAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Draft pengajuan berhasil dihapus.');
        $this->closePanels();
    }

    public function exportExcel()
    {
        return Excel::download(
            new ApplicationsExport($this->listParams()),
            'pengajuan-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportCsv()
    {
        return Excel::download(
            new ApplicationsExport($this->listParams()),
            'pengajuan-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    public function exportPdf()
    {
        $records = app(ApplicationService::class)->forExport($this->listParams());

        $pdf = Pdf::loadView('exports.applications-pdf', [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'pengajuan-'.now()->format('Ymd-His').'.pdf',
        );
    }

    public function printData(): StreamedResponse
    {
        $records = app(ApplicationService::class)->forExport($this->listParams());

        return response()->streamDownload(function () use ($records): void {
            echo view('exports.applications-print', [
                'records' => $records,
                'generatedAt' => now(),
            ])->render();
        }, 'pengajuan-cetak-'.now()->format('Ymd-His').'.html', [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return $this->tableParams([
            'type' => $this->type,
            'service_id' => $this->service_id,
            'hospital_unit_id' => $this->hospital_unit_id,
        ]);
    }

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        $typeMap = [
            'applications.research' => ApplicationType::ResearchPermit->value,
            'applications.data-collection' => ApplicationType::DataCollectionPermit->value,
        ];

        if (isset($typeMap[$name])) {
            $this->type = $typeMap[$name];
        }

        $statusMap = [
            'applications.draft' => ApplicationStatus::Draft->value,
            'applications.awaiting-verification' => ApplicationStatus::AwaitingVerification->value,
            'applications.revision' => ApplicationStatus::RevisionRequired->value,
            'applications.awaiting-tariff' => ApplicationStatus::AwaitingTariff->value,
            'applications.awaiting-payment' => ApplicationStatus::AwaitingPayment->value,
            'applications.awaiting-approval' => ApplicationStatus::AwaitingApproval->value,
            'applications.completed' => ApplicationStatus::Completed->value,
            'applications.rejected' => ApplicationStatus::Rejected->value,
        ];

        if (isset($statusMap[$name])) {
            $this->status = $statusMap[$name];
        }

        $this->title = match ($name) {
            'applications.research' => 'Pengajuan Penelitian',
            'applications.data-collection' => 'Pengajuan Pengambilan Data',
            'applications.draft' => 'Draft Pengajuan',
            'applications.awaiting-verification' => 'Menunggu Verifikasi',
            'applications.revision' => 'Perlu Revisi',
            'applications.awaiting-tariff' => 'Menunggu Penetapan Tarif',
            'applications.awaiting-payment' => 'Menunggu Pembayaran',
            'applications.awaiting-approval' => 'Menunggu Persetujuan',
            'applications.completed' => 'Pengajuan Selesai',
            'applications.rejected' => 'Pengajuan Ditolak',
            default => 'Semua Pengajuan',
        };

        $this->description = match ($name) {
            'applications.research' => 'Daftar pengajuan izin penelitian.',
            'applications.data-collection' => 'Daftar pengajuan izin pengambilan data.',
            default => 'Kelola seluruh pengajuan izin penelitian dan pengambilan data.',
        };
    }
}
