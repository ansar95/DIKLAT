<?php

namespace App\Livewire\Tariff;

use App\Exports\TariffDeterminationsExport;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Master\Service;
use App\Services\Tariff\TariffDeterminationService;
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
#[Title('Penetapan Tarif')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Penetapan Tarif';

    public string $description = 'Tetapkan biaya administrasi dan terbitkan invoice untuk pemohon.';

    #[Url]
    public string $type = '';

    public function mount(): void
    {
        $this->sort = 'verification_completed_at';
        $this->direction = 'asc';
        $this->applyRoutePresets();
    }

    public function render(TariffDeterminationService $service)
    {
        return view('livewire.tariff.index', [
            'records' => $service->list($this->listParams()),
            'services' => Service::query()->active()->orderBy('sort_order')->get(['id', 'name']),
            'types' => ApplicationType::cases(),
            'statusOptions' => [
                ['value' => ApplicationStatus::AwaitingTariff->value, 'label' => 'Menunggu Penetapan Tarif'],
                ['value' => 'tariff_determined', 'label' => 'Tarif Ditetapkan'],
                ['value' => ApplicationStatus::AwaitingPayment->value, 'label' => 'Menunggu Pembayaran'],
            ],
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(TariffDeterminationService::class)->list($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    public function exportExcel()
    {
        return Excel::download(
            new TariffDeterminationsExport($this->listParams()),
            'penetapan-tarif-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function exportCsv()
    {
        return Excel::download(
            new TariffDeterminationsExport($this->listParams()),
            'penetapan-tarif-'.now()->format('Ymd-His').'.csv',
            \Maatwebsite\Excel\Excel::CSV,
        );
    }

    public function exportPdf()
    {
        $records = app(TariffDeterminationService::class)->forExport($this->listParams());

        $pdf = Pdf::loadView('exports.tariff-determinations-pdf', [
            'records' => $records,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'penetapan-tarif-'.now()->format('Ymd-His').'.pdf',
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return $this->tableParams([
            'type' => $this->type,
        ]);
    }

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        $this->status = match ($name) {
            'tariff.awaiting' => ApplicationStatus::AwaitingTariff->value,
            'tariff.determined' => 'tariff_determined',
            'tariff.awaiting-payment' => ApplicationStatus::AwaitingPayment->value,
            default => $this->status,
        };

        $this->title = match ($name) {
            'tariff.awaiting' => 'Menunggu Penetapan Tarif',
            'tariff.determined' => 'Tarif Ditetapkan',
            'tariff.awaiting-payment' => 'Menunggu Pembayaran',
            default => 'Penetapan Tarif',
        };

        $this->description = match ($name) {
            'tariff.awaiting' => 'Permohonan yang telah lolos verifikasi dan menunggu penetapan tarif.',
            'tariff.determined' => 'Permohonan yang sudah memiliki penetapan tarif dan invoice.',
            'tariff.awaiting-payment' => 'Permohonan yang menunggu pembayaran dari pemohon.',
            default => 'Tetapkan biaya administrasi dan terbitkan invoice untuk pemohon.',
        };
    }
}
