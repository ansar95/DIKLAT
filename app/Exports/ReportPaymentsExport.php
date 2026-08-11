<?php

namespace App\Exports;

use App\Models\Invoice;
use App\Services\Report\ReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReportPaymentsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(ReportService::class)->exportPayments($this->params);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor Invoice',
            'Nomor Registrasi',
            'Nama Pemohon',
            'Jenis Layanan',
            'Total Tagihan',
            'Status',
            'Tanggal Terbit',
            'Jatuh Tempo',
            'Tanggal Verifikasi Bayar',
        ];
    }

    /**
     * @param  Invoice  $invoice
     * @return list<string|null>
     */
    public function map($invoice): array
    {
        return [
            $invoice->invoice_number,
            $invoice->application?->displayNumber(),
            $invoice->application?->applicant?->full_name,
            $invoice->application?->service?->name,
            $invoice->formattedTotal(),
            $invoice->status?->label(),
            $invoice->issued_at?->format('d/m/Y H:i'),
            $invoice->due_at?->format('d/m/Y H:i'),
            $invoice->paymentSubmission?->verified_at?->format('d/m/Y H:i'),
        ];
    }
}
