<?php

namespace App\Exports;

use App\Services\Report\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use stdClass;

class ReportAuditTrailExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(ReportService::class)->exportAuditTrail($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Waktu',
            'Pengguna',
            'Modul',
            'Aktivitas',
            'Nomor Registrasi',
            'IP Address',
            'Browser',
            'Hasil / Keterangan',
        ];
    }

    /**
     * @param  stdClass  $row
     * @return list<string|null>
     */
    public function map($row): array
    {
        $occurredAt = $row->occurred_at ?? null;

        return [
            $occurredAt instanceof \DateTimeInterface ? $occurredAt->format('d/m/Y H:i') : (string) $occurredAt,
            $row->user_name ?? '—',
            $row->module ?? '—',
            $row->activity ?? '—',
            $row->registration_number ?? '—',
            $row->ip_address ?? '—',
            $row->browser ?? '—',
            $row->result ?? '—',
        ];
    }
}
