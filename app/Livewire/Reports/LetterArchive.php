<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Reports\Concerns\InteractsWithReportTable;
use App\Services\Approval\ApprovalService;
use App\Services\Report\ReportService;
use App\Support\Enums\LetterType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Arsip Surat — Laporan')]
class LetterArchive extends Component
{
    use AuthorizesRequests;
    use InteractsWithReportTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Arsip Surat';

    public string $description = 'Arsip surat izin dan surat keterangan selesai dengan filter laporan global.';

    public string $letter_type = '';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->sort = 'issued_at';
        $this->direction = 'desc';
    }

    public function updatingLetterType(): void
    {
        $this->resetPage();
    }

    public function render(ReportService $service)
    {
        return view('livewire.reports.letter-archive', [
            'records' => $service->paginateLetters(array_merge($this->filters(), [
                'letter_type' => $this->letter_type ?: null,
            ])),
            'options' => $service->filterOptions(),
            'letterTypes' => LetterType::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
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
