<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportFilters;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Laporan Pendapatan')]
class Revenue extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportFilters;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Laporan Pendapatan';

    public string $description = 'Grafik dan ringkasan pendapatan tarif permohonan.';

    public string $chartView = 'monthly';

    public function mount(): void
    {
        Gate::authorize('reports.view');
    }

    public function render(ReportService $service)
    {
        $series = $service->revenueSeries($this->filters());
        $totals = $service->paymentTotals($this->filters());

        return view('livewire.reports.revenue', [
            'series' => $series,
            'totals' => $totals,
            'options' => $service->filterOptions(),
            'chartKey' => md5(json_encode([$this->filters(), $this->chartView])),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
