<?php

namespace App\Exports;

use App\Models\ApplicationDocument;
use App\Services\Report\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReportDocumentsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(ReportService::class)->exportDocuments($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor Registrasi',
            'Nama Pemohon',
            'Persyaratan',
            'Nama File',
            'Ukuran',
            'Status Verifikasi',
            'Diunggah',
            'Versi (Diperbarui)',
        ];
    }

    /**
     * @param  ApplicationDocument  $document
     * @return list<string|null>
     */
    public function map($document): array
    {
        return [
            $document->application?->displayNumber(),
            $document->application?->applicant?->full_name,
            $document->requirement?->name,
            $document->original_name,
            $document->formattedSize(),
            $document->verification_status?->label(),
            $document->created_at?->format('d/m/Y H:i'),
            $document->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
