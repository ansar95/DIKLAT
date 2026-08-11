<?php

namespace App\Exports;

use App\Models\PaymentSubmission;
use App\Services\Payment\PaymentVerificationService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PaymentVerificationsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        protected array $params = [],
    ) {}

    public function collection(): Collection
    {
        return app(PaymentVerificationService::class)->forExport($this->params);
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
            'Nominal Tagihan',
            'Nominal Transfer',
            'Tanggal Transfer',
            'Tanggal Upload',
            'Status Pembayaran',
            'Status Permohonan',
        ];
    }

    /**
     * @param  PaymentSubmission  $submission
     * @return list<string|null>
     */
    public function map($submission): array
    {
        return [
            $submission->invoice?->invoice_number,
            $submission->application?->displayNumber(),
            $submission->applicant?->full_name,
            $submission->application?->service?->name,
            $submission->invoice?->formattedTotal(),
            $submission->formattedAmount(),
            $submission->transfer_date?->format('d/m/Y'),
            $submission->submitted_at?->format('d/m/Y H:i'),
            $submission->status?->label(),
            $submission->application?->status?->label(),
        ];
    }
}
