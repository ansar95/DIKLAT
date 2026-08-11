<?php

namespace App\Exports;

use App\Models\Applicant;
use App\Services\Applicant\ApplicantService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ApplicantsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(ApplicantService::class)->forExport($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'Email',
            'Nomor HP',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Kampus',
            'Jenjang',
            'Program Studi',
            'Jurusan',
            'Status',
            'Tanggal Daftar',
        ];
    }

    /**
     * @param  Applicant  $applicant
     * @return list<string|null>
     */
    public function map($applicant): array
    {
        return [
            $applicant->full_name,
            $applicant->email,
            $applicant->phone,
            $applicant->gender?->label(),
            $applicant->birth_place,
            $applicant->birth_date?->format('d/m/Y'),
            $applicant->campus?->name,
            $applicant->educationLevel?->name,
            $applicant->studyProgram?->name,
            $applicant->major?->name,
            $applicant->is_active ? 'Aktif' : 'Tidak Aktif',
            $applicant->created_at?->format('d/m/Y H:i'),
        ];
    }
}
