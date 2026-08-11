<?php

namespace App\Exports;

use App\Models\IssuedLetter;
use App\Services\Report\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReportLettersExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(ReportService::class)->exportLetters($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor Surat',
            'Nomor Registrasi',
            'Nama Pemohon',
            'Kampus',
            'Penandatangan',
            'Tanggal Terbit',
            'Status',
            'Email Terkirim',
            'Jumlah Download',
        ];
    }

    /**
     * @param  IssuedLetter  $letter
     * @return list<string|null>
     */
    public function map($letter): array
    {
        return [
            $letter->letter_number,
            $letter->application?->displayNumber(),
            $letter->application?->applicant?->full_name,
            $letter->application?->applicant?->campus?->name,
            $letter->signatory?->name,
            $letter->issued_at?->format('d/m/Y H:i'),
            $letter->status?->label(),
            $letter->emailed_at?->format('d/m/Y H:i') ?? '—',
            (string) ($letter->download_count ?? 0),
        ];
    }
}
