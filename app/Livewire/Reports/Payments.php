<?php

namespace App\Livewire\Reports;

use App\Exports\ReportPaymentsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportExports;
use App\Livewire\Reports\Concerns\InteractsWithReportTable;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Laporan Pembayaran')]
class Payments extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportExports;
    use InteractsWithReportTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Laporan Pembayaran';

    public string $description = 'Rekapitulasi tagihan dan status pembayaran permohonan.';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->sort = 'issued_at';
        $this->direction = 'desc';
    }

    public function render(ReportService $service)
    {
        return view('livewire.reports.payments', [
            'records' => $service->paginatePayments($this->filters()),
            'totals' => $service->paymentTotals($this->filters()),
            'options' => $service->filterOptions(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function exportExcel()
    {
        return $this->downloadExcel(ReportPaymentsExport::class, $this->filters(), 'laporan-pembayaran');
    }

    public function exportCsv()
    {
        return $this->downloadCsv(ReportPaymentsExport::class, $this->filters(), 'laporan-pembayaran');
    }

    public function exportPdf()
    {
        return $this->downloadPdf(
            $this->filters(),
            'exports.report-payments-pdf',
            'laporan-pembayaran',
            fn (array $params) => app(ReportService::class)->exportPayments($params),
        );
    }
}
