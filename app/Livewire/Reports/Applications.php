<?php

namespace App\Livewire\Reports;

use App\Exports\ReportApplicationsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportExports;
use App\Livewire\Reports\Concerns\InteractsWithReportTable;
use App\Services\Report\ReportService;
use App\Support\Enums\ApplicationType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Laporan Permohonan')]
class Applications extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportExports;
    use InteractsWithReportTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Laporan Permohonan';

    public string $description = 'Rekapitulasi seluruh permohonan izin penelitian dan pengambilan data.';

    public string $preset = '';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->sort = 'created_at';
        $this->direction = 'desc';
        $this->applyRoutePresets();
    }

    public function render(ReportService $service)
    {
        return view('livewire.reports.applications', [
            'records' => $service->paginateApplications($this->filters()),
            'options' => $service->filterOptions(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function exportExcel()
    {
        return $this->downloadExcel(ReportApplicationsExport::class, $this->filters(), 'laporan-permohonan');
    }

    public function exportCsv()
    {
        return $this->downloadCsv(ReportApplicationsExport::class, $this->filters(), 'laporan-permohonan');
    }

    public function exportPdf()
    {
        return $this->downloadPdf(
            $this->filters(),
            'exports.report-applications-pdf',
            'laporan-permohonan',
            fn (array $params) => app(ReportService::class)->exportApplications($params),
        );
    }

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        if ($name === 'reports.research' || $this->preset === 'research') {
            $this->type = ApplicationType::ResearchPermit->value;
            $this->title = 'Laporan Penelitian';
            $this->description = 'Rekapitulasi permohonan izin penelitian.';
        } elseif ($name === 'reports.data-collection' || $this->preset === 'data') {
            $this->type = ApplicationType::DataCollectionPermit->value;
            $this->title = 'Laporan Pengambilan Data';
            $this->description = 'Rekapitulasi permohonan izin pengambilan data.';
        }
    }
}
