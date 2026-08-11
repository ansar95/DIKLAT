<?php

namespace App\Livewire\Reports;

use App\Exports\ReportDocumentsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportExports;
use App\Livewire\Reports\Concerns\InteractsWithReportTable;
use App\Models\ApplicationDocument;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Arsip Dokumen')]
class DocumentArchive extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportExports;
    use InteractsWithReportTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Arsip Dokumen';

    public string $description = 'Arsip berkas persyaratan permohonan yang diunggah pemohon.';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->sort = 'created_at';
        $this->direction = 'desc';
    }

    public function render(ReportService $service)
    {
        $records = $service->paginateDocuments($this->filters());

        return view('livewire.reports.document-archive', [
            'records' => $records,
            'grouped' => $records->getCollection()->groupBy(fn (ApplicationDocument $doc) => $doc->application_id),
            'options' => $service->filterOptions(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function exportExcel()
    {
        return $this->downloadExcel(ReportDocumentsExport::class, $this->filters(), 'laporan-arsip-dokumen');
    }

    public function exportCsv()
    {
        return $this->downloadCsv(ReportDocumentsExport::class, $this->filters(), 'laporan-arsip-dokumen');
    }

    public function exportPdf()
    {
        return $this->downloadPdf(
            $this->filters(),
            'exports.report-documents-pdf',
            'laporan-arsip-dokumen',
            fn (array $params) => app(ReportService::class)->exportDocuments($params),
        );
    }

    public function download(string $documentId): ?StreamedResponse
    {
        $document = ApplicationDocument::query()->find($documentId);

        if (! $document || blank($document->file_path)) {
            $this->toastError('File dokumen tidak ditemukan.');

            return null;
        }

        $disk = config('diklat.upload.disk', 'public');

        if (! Storage::disk($disk)->exists($document->file_path)) {
            $this->toastError('File dokumen tidak ditemukan di storage.');

            return null;
        }

        return Storage::disk($disk)->download($document->file_path, $document->original_name);
    }
}
