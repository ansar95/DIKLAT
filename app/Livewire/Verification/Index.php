<?php

namespace App\Livewire\Verification;

use App\Exports\VerificationsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Master\Service;
use App\Services\Verification\VerificationService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
#[Title('Verifikasi Berkas')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Verifikasi Berkas';

    public string $description = 'Periksa kelengkapan dan kesesuaian dokumen permohonan.';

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

    public function render(VerificationService $service)
    {
        return view('livewire.verification.index', [
            'records' => $service->list($this->listParams()),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'statuses' => ApplicationStatus::verificationMenuStatuses(),
            'types' => ApplicationType::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(VerificationService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function exportExcel()
    {
        return Excel::download(
            new VerificationsExport($this->listParams()),
            'verifikasi-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportCsv()
    {
        return Excel::download(
            new VerificationsExport($this->listParams()),
            'verifikasi-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    public function exportPdf()
    {
        $records = app(VerificationService::class)->forExport($this->listParams());

        $pdf = Pdf::loadView('exports.verifications-pdf', [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'verifikasi-'.now()->format('Ymd-His').'.pdf',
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

        $statusMap = [
            'verification.awaiting' => ApplicationStatus::AwaitingVerification->value,
            'verification.revision' => ApplicationStatus::RevisionRequired->value,
            'verification.approved' => ApplicationStatus::AwaitingTariff->value,
            'verification.rejected' => ApplicationStatus::Rejected->value,
        ];

        if (isset($statusMap[$name])) {
            $this->status = $statusMap[$name];
        }

        $this->title = match ($name) {
            'verification.awaiting' => 'Menunggu Verifikasi',
            'verification.revision' => 'Perlu Revisi',
            'verification.approved' => 'Disetujui (Verifikasi)',
            'verification.rejected' => 'Ditolak (Verifikasi)',
            default => 'Semua Permohonan Verifikasi',
        };

        $this->description = match ($name) {
            'verification.awaiting' => 'Antrean permohonan yang menunggu pemeriksaan berkas.',
            'verification.revision' => 'Permohonan yang memerlukan perbaikan dokumen.',
            'verification.approved' => 'Berkas telah disetujui dan menunggu penetapan tarif.',
            'verification.rejected' => 'Permohonan yang ditolak pada tahap verifikasi.',
            default => 'Periksa kelengkapan dan kesesuaian dokumen permohonan.',
        };
    }
}
