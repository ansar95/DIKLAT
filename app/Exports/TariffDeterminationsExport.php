<?php

namespace App\Exports;

use App\Models\Application;
use App\Services\Tariff\TariffDeterminationService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TariffDeterminationsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(TariffDeterminationService::class)->forExport($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor Registrasi',
            'Nama Pemohon',
            'Jenis Layanan',
            'Judul',
            'Tanggal Lolos Verifikasi',
            'Tarif',
            'Status',
            'Nomor Invoice',
        ];
    }

    /**
     * @param  Application  $application
     * @return list<string|null>
     */
    public function map($application): array
    {
        return [
            $application->displayNumber(),
            $application->applicant?->full_name,
            $application->service?->name,
            $application->title,
            $application->verification_completed_at?->format('d/m/Y H:i'),
            $application->invoice?->formattedTotal() ?? '—',
            $application->status?->label(),
            $application->invoice?->invoice_number,
        ];
    }
}
