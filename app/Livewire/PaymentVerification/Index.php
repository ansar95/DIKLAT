<?php

namespace App\Livewire\PaymentVerification;

use App\Exports\PaymentVerificationsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Master\Service;
use App\Services\Payment\PaymentVerificationService;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\PaymentSubmissionStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Verifikasi Pembayaran')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Verifikasi Pembayaran';

    public string $description = 'Verifikasi bukti pembayaran yang diunggah pemohon.';

    #[Url]
    public string $type = '';

    #[Url]
    public string $service_id = '';

    public function mount(): void
    {
        $this->sort = 'submitted_at';
        $this->direction = 'asc';
        $this->applyRoutePresets();
    }

    public function render(PaymentVerificationService $service)
    {
        return view('livewire.payment-verification.index', [
            'records' => $service->list($this->listParams()),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'statusOptions' => collect(PaymentSubmissionStatus::verificationMenuStatuses())
                ->map(fn (PaymentSubmissionStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->all(),
            'types' => ApplicationType::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(PaymentVerificationService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function exportExcel()
    {
        return Excel::download(
            new PaymentVerificationsExport($this->listParams()),
            'verifikasi-pembayaran-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportCsv()
    {
        return Excel::download(
            new PaymentVerificationsExport($this->listParams()),
            'verifikasi-pembayaran-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    public function exportPdf()
    {
        $records = app(PaymentVerificationService::class)->forExport($this->listParams());

        $pdf = Pdf::loadView('exports.payment-verifications-pdf', [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'verifikasi-pembayaran-'.now()->format('Ymd-His').'.pdf',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return $this->tableParams([
            'type' => $this->type,
            'service_id' => $this->service_id,
        ]);
    }

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        $this->status = match ($name) {
            'payment-verification.awaiting' => PaymentSubmissionStatus::AwaitingVerification->value,
            'payment-verification.approved' => PaymentSubmissionStatus::Approved->value,
            'payment-verification.reupload' => PaymentSubmissionStatus::ReuploadRequired->value,
            'payment-verification.rejected' => PaymentSubmissionStatus::Rejected->value,
            default => $this->status,
        };

        $this->title = match ($name) {
            'payment-verification.awaiting' => 'Menunggu Verifikasi',
            'payment-verification.approved' => 'Pembayaran Disetujui',
            'payment-verification.reupload' => 'Perlu Upload Ulang',
            'payment-verification.rejected' => 'Pembayaran Ditolak',
            default => 'Verifikasi Pembayaran',
        };

        $this->description = match ($name) {
            'payment-verification.awaiting' => 'Antrean bukti pembayaran yang menunggu verifikasi petugas.',
            'payment-verification.approved' => 'Pembayaran yang telah disetujui dan lanjut ke persetujuan.',
            'payment-verification.reupload' => 'Pembayaran yang memerlukan upload ulang bukti dari pemohon.',
            'payment-verification.rejected' => 'Pembayaran yang ditolak pada tahap verifikasi.',
            default => 'Verifikasi bukti pembayaran yang diunggah pemohon.',
        };
    }
}
