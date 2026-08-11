<?php

namespace App\Livewire\Reports\Concerns;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

trait InteractsWithReportExports
{
    /**
     * @param  class-string  $exportClass
     * @param  array<string, mixed>  $params
     */
    protected function downloadExcel(string $exportClass, array $params, string $basename): mixed
    {
        Gate::authorize('reports.export');

        return Excel::download(
            new $exportClass($params),
            $basename.'-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    /**
     * @param  class-string  $exportClass
     * @param  array<string, mixed>  $params
     */
    protected function downloadCsv(string $exportClass, array $params, string $basename): mixed
    {
        Gate::authorize('reports.export');

        return Excel::download(
            new $exportClass($params),
            $basename.'-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function downloadPdf(array $params, string $view, string $basename, callable $recordsResolver): mixed
    {
        Gate::authorize('reports.export');

        $records = $recordsResolver($params);

        $pdf = Pdf::loadView($view, [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $basename.'-'.now()->format('Ymd-His').'.pdf',
        );
    }
}
