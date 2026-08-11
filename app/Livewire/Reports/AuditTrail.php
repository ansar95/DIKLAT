<?php

namespace App\Livewire\Reports;

use App\Exports\ReportAuditTrailExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportExports;
use App\Livewire\Reports\Concerns\InteractsWithReportTable;
use App\Models\User;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Audit Trail')]
class AuditTrail extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportExports;
    use InteractsWithReportTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Audit Trail';

    public string $description = 'Riwayat aktivitas permohonan, pemohon, dan autentikasi.';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->sort = '';
        $this->direction = 'desc';
    }

    public function render(ReportService $service)
    {
        $users = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.reports.audit-trail', [
            'records' => $service->paginateAuditTrail($this->filters()),
            'options' => $service->filterOptions(),
            'users' => $users,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function exportExcel()
    {
        return $this->downloadExcel(ReportAuditTrailExport::class, $this->filters(), 'laporan-audit-trail');
    }

    public function exportCsv()
    {
        return $this->downloadCsv(ReportAuditTrailExport::class, $this->filters(), 'laporan-audit-trail');
    }

    public function exportPdf()
    {
        return $this->downloadPdf(
            $this->filters(),
            'exports.report-audit-pdf',
            'laporan-audit-trail',
            fn (array $params) => app(ReportService::class)->exportAuditTrail($params),
        );
    }
}
