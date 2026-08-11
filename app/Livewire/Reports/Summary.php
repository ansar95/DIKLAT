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
#[Title('Laporan — Ringkasan')]
class Summary extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportFilters;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Ringkasan Laporan';

    public string $description = 'Statistik operasional permohonan, surat, dan pendapatan.';

    public function mount(): void
    {
        Gate::authorize('reports.view');
    }

    public function render(ReportService $service)
    {
        $stats = $service->summaryStats($this->filters());

        return view('livewire.reports.summary', [
            'stats' => $stats,
            'options' => $service->filterOptions(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
