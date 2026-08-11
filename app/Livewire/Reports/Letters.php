<?php

namespace App\Livewire\Reports;

use App\Exports\ReportLettersExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportExports;
use App\Livewire\Reports\Concerns\InteractsWithReportTable;
use App\Services\Approval\ApprovalService;
use App\Services\Report\ReportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Laporan Surat Izin')]
class Letters extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportExports;
    use InteractsWithReportTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Laporan Surat Izin';

    public string $description = 'Rekapitulasi surat izin yang diterbitkan.';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->sort = 'issued_at';
        $this->direction = 'desc';
    }

    public function render(ReportService $service)
    {
        return view('livewire.reports.letters', [
            'records' => $service->paginateLetters($this->filters()),
            'options' => $service->filterOptions(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function exportExcel()
    {
        return $this->downloadExcel(ReportLettersExport::class, $this->filters(), 'laporan-surat-izin');
    }

    public function exportCsv()
    {
        return $this->downloadCsv(ReportLettersExport::class, $this->filters(), 'laporan-surat-izin');
    }

    public function exportPdf()
    {
        return $this->downloadPdf(
            $this->filters(),
            'exports.report-letters-pdf',
            'laporan-surat-izin',
            fn (array $params) => app(ReportService::class)->exportLetters($params),
        );
    }

    public function download(string $letterId): ?StreamedResponse
    {
        $letter = app(ApprovalService::class)->markLetterDownloaded($letterId);
        $disk = config('diklat.letter.disk', 'public');

        if (! Storage::disk($disk)->exists($letter->pdf_path)) {
            $this->toastError('File PDF surat tidak ditemukan.');

            return null;
        }

        return Storage::disk($disk)->download(
            $letter->pdf_path,
            'Surat-'.str_replace('/', '-', $letter->letter_number).'.pdf',
        );
    }

    public function resend(string $letterId): void
    {
        try {
            app(ApprovalService::class)->resendLetterEmail($letterId);
            $this->toastSuccess('Email surat berhasil dikirim ulang.');
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }
}
