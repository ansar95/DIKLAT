<?php

namespace App\Exports;

use App\Models\Application;
use App\Services\Report\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReportApplicationsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(ReportService::class)->exportApplications($this->params);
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
            'Judul / Tujuan',
            'Kampus',
            'Program Studi',
            'Status',
            'Tanggal Pengajuan',
            'Hari Penyelesaian',
            'Petugas Terakhir',
            'Nomor Surat',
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
            $application->type?->label(),
            $application->title,
            $application->applicant?->campus?->name,
            $application->applicant?->studyProgram?->name,
            $application->status?->label(),
            $application->submitted_at?->format('d/m/Y H:i'),
            $application->completion_days !== null ? (string) $application->completion_days : '—',
            $application->last_petugas ?? '—',
            $application->issuedLetter?->letter_number,
        ];
    }
}
