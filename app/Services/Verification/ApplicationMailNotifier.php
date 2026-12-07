<?php

namespace App\Services\Verification;

use App\Mail\TemplatedApplicationMail;
use App\Models\ActivityCompletion;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\IssuedLetter;
use App\Models\PaymentSubmission;
use App\Services\Concerns\BaseService;
use App\Services\Mail\EmailTemplateRenderer;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\ApprovalDecision;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ApplicationMailNotifier extends BaseService
{
    public function __construct(
        protected EmailTemplateRenderer $renderer,
    ) {}

    public function sendReceivedForVerification(Application $application): void
    {
        $code = $application->type === ApplicationType::ResearchPermit
            ? 'PEN_SUBMITTED'
            : 'DATA_SUBMITTED';

        // Prefer dedicated verification template when available
        $this->send($application, 'APP_VERIFICATION_RECEIVED', $code);
    }

    public function sendRevisionRequired(Application $application, string $notesSummary = ''): void
    {
        $this->send($application, 'APP_REVISION_REQUIRED', null, [
            'catatan_revisi' => $notesSummary !== '' ? $notesSummary : 'Silakan periksa portal untuk detail revisi per dokumen.',
        ]);
    }

    public function sendRejected(Application $application, string $notesSummary = ''): void
    {
        $this->send($application, 'APP_REJECTED', null, [
            'catatan_penolakan' => $notesSummary !== '' ? $notesSummary : 'Pengajuan Anda ditolak pada tahap verifikasi berkas.',
        ]);
    }

    public function sendVerificationApproved(Application $application): void
    {
        $this->send($application, 'APP_VERIFICATION_APPROVED');
    }

    public function sendInvoiceIssued(Application $application, Invoice $invoice): void
    {
        $application->loadMissing(['applicant', 'service']);
        $invoice->loadMissing('bankAccount');

        $feeLines = collect([
            ['name' => 'Biaya administrasi', 'amount' => (float) $invoice->final_base_amount],
        ])->merge($invoice->additionalFeeRows())
            ->map(fn (array $row) => '<li>'.e($row['name']).': Rp '.number_format((float) $row['amount'], 0, ',', '.').'</li>')
            ->implode('');

        $paymentUrl = route('payments.show', $invoice);

        $this->send($application, 'APP_INVOICE_ISSUED', null, [
            'nomor_invoice' => $invoice->invoice_number,
            'total_pembayaran' => $invoice->formattedTotal(),
            'rincian_biaya' => '<ul>'.$feeLines.'</ul>',
            'nama_bank' => $invoice->bankAccount?->bank_name ?? '',
            'nomor_rekening' => $invoice->bankAccount?->account_number ?? '',
            'atas_nama' => $invoice->bankAccount?->account_holder ?? '',
            'batas_pembayaran' => $invoice->due_at?->format('d/m/Y H:i') ?? '',
            'catatan_pembayaran' => $invoice->payment_notes ?? '-',
            'tautan_pembayaran' => '<a href="'.e($paymentUrl).'">Buka halaman pembayaran</a>',
            'url_pembayaran' => $paymentUrl,
        ]);
    }

    public function sendPaymentProofReceived(Application $application, PaymentSubmission $submission): void
    {
        $application->loadMissing(['applicant', 'service']);
        $submission->loadMissing('invoice');

        $detailUrl = route('payments.show', $submission->invoice_id);

        $this->send($application, 'APP_PAYMENT_SUBMITTED', null, [
            'nomor_invoice' => $submission->invoice?->invoice_number ?? '',
            'nominal_transfer' => $submission->formattedAmount(),
            'tanggal_transfer' => $submission->transfer_date?->format('d/m/Y') ?? '',
            'bank_pengirim' => $submission->sender_bank,
            'nama_pengirim' => $submission->sender_account_name,
            'status' => 'Menunggu Verifikasi Pembayaran',
            'tautan_pembayaran' => '<a href="'.e($detailUrl).'">Lihat detail pembayaran</a>',
            'url_pembayaran' => $detailUrl,
        ]);
    }

    public function sendPaymentApproved(Application $application, PaymentSubmission $submission): void
    {
        $application->loadMissing(['applicant', 'service']);
        $submission->loadMissing('invoice');

        $this->send($application, 'APP_PAYMENT_APPROVED', null, [
            'nomor_invoice' => $submission->invoice?->invoice_number ?? '',
            'nominal_transfer' => $submission->formattedAmount(),
            'status' => 'Menunggu Persetujuan',
            'catatan_verifikasi' => $submission->verification_notes ?: '-',
        ]);
    }

    public function sendPaymentReuploadRequested(Application $application, PaymentSubmission $submission): void
    {
        $application->loadMissing(['applicant', 'service']);
        $submission->loadMissing('invoice');

        $detailUrl = route('payments.show', $submission->invoice_id);

        $this->send($application, 'APP_PAYMENT_REUPLOAD', null, [
            'nomor_invoice' => $submission->invoice?->invoice_number ?? '',
            'nominal_transfer' => $submission->formattedAmount(),
            'status' => 'Perlu Upload Ulang Bukti Pembayaran',
            'catatan_verifikasi' => $submission->verification_notes ?: '-',
            'tautan_pembayaran' => '<a href="'.e($detailUrl).'">Unggah ulang bukti pembayaran</a>',
            'url_pembayaran' => $detailUrl,
        ]);
    }

    public function sendPaymentRejected(Application $application, PaymentSubmission $submission): void
    {
        $application->loadMissing(['applicant', 'service']);
        $submission->loadMissing('invoice');

        $this->send($application, 'APP_PAYMENT_REJECTED', null, [
            'nomor_invoice' => $submission->invoice?->invoice_number ?? '',
            'nominal_transfer' => $submission->formattedAmount(),
            'status' => 'Ditolak',
            'catatan_verifikasi' => $submission->verification_notes ?: '-',
        ]);
    }

    public function sendLetterIssued(Application $application, IssuedLetter $letter): void
    {
        $application->loadMissing(['applicant', 'service']);
        $disk = config('diklat.letter.disk', 'public');
        $pdfAbsolute = Storage::disk($disk)->path($letter->pdf_path);

        $this->send($application, 'APP_LETTER_ISSUED', null, [
            'nomor_surat' => $letter->letter_number,
            'tanggal_terbit' => $letter->issued_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'status' => 'Selesai',
            'url_verifikasi' => $letter->verificationUrl(),
            'tautan_verifikasi' => '<a href="'.e($letter->verificationUrl()).'">Verifikasi keaslian surat</a>',
        ], [
            [
                'path' => $pdfAbsolute,
                'name' => 'Surat-'.$letter->letter_number.'.pdf',
                'mime' => 'application/pdf',
            ],
        ]);
    }

    public function sendApprovalRejected(Application $application, string $notes): void
    {
        $this->send($application, 'APP_APPROVAL_REJECTED', null, [
            'catatan_penolakan' => $notes,
            'status' => 'Ditolak',
        ]);
    }

    public function sendApprovalReturned(Application $application, ApprovalDecision $decision, string $notes): void
    {
        $this->send($application, 'APP_APPROVAL_RETURNED', null, [
            'tahap_tujuan' => $decision->label(),
            'catatan_pengembalian' => $notes,
            'status' => $decision->resultingApplicationStatus()->label(),
        ]);
    }

    public function sendCompletionSubmitted(Application $application, ActivityCompletion $completion): void
    {
        $this->send($application, 'COMPLETION_SUBMITTED', null, $this->completionVariables($application, $completion, [
            'status' => 'Menunggu Verifikasi Penyelesaian',
        ]));
    }

    public function sendCompletionRevisionRequired(Application $application, ActivityCompletion $completion, string $notesSummary): void
    {
        $this->send($application, 'COMPLETION_REVISION_REQUIRED', null, $this->completionVariables($application, $completion, [
            'status' => 'Perlu Revisi Penyelesaian',
            'catatan_revisi' => nl2br(e($notesSummary)),
        ]));
    }

    public function sendCompletionApproved(Application $application, ActivityCompletion $completion): void
    {
        $this->send($application, 'COMPLETION_APPROVED', null, $this->completionVariables($application, $completion, [
            'status' => 'Selesai',
            'catatan_verifikasi' => nl2br(e($completion->decision_notes ?: '-')),
        ]));
    }

    public function sendCompletionRejected(Application $application, ActivityCompletion $completion, string $notes): void
    {
        $this->send($application, 'COMPLETION_REJECTED', null, $this->completionVariables($application, $completion, [
            'status' => 'Penyelesaian Ditolak',
            'catatan_penolakan' => nl2br(e($notes)),
        ]));
    }

    public function sendCompletionLetterIssued(Application $application, IssuedLetter $letter): void
    {
        $application->loadMissing(['applicant', 'service', 'activityCompletion']);
        $disk = config('diklat.letter.disk', 'public');

        $this->send($application, 'COMPLETION_LETTER_ISSUED', null, $this->completionVariables($application, $application->activityCompletion, [
            'nomor_surat' => $letter->letter_number,
            'tanggal_terbit' => $letter->issued_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'status' => 'Selesai',
            'url_verifikasi' => $letter->verificationUrl(),
            'tautan_verifikasi' => '<a href="'.e($letter->verificationUrl()).'">Verifikasi keaslian surat</a>',
        ]), [
            [
                'path' => Storage::disk($disk)->path($letter->pdf_path),
                'name' => 'Surat-Keterangan-Selesai-'.str_replace('/', '-', $letter->letter_number).'.pdf',
                'mime' => 'application/pdf',
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function completionVariables(Application $application, ?ActivityCompletion $completion, array $extra = []): array
    {
        $url = route('completion.confirm', $application);

        return array_merge([
            'jenis_kegiatan' => $application->activityTypeLabel(),
            'tanggal_pelaksanaan' => $completion?->periodLabel() ?? '-',
            'nomor_surat_izin' => $application->issuedLetter?->letter_number ?? '-',
            'url_konfirmasi' => $url,
            'tautan_konfirmasi' => '<a href="'.e($url).'">Buka halaman konfirmasi penyelesaian</a>',
        ], $extra);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @param  list<array{path: string, name?: string, mime?: string}>  $attachments
     */
    protected function send(
        Application $application,
        string $primaryCode,
        ?string $fallbackCode = null,
        array $extra = [],
        array $attachments = [],
    ): void {
        $application->loadMissing('applicant');
        $email = $application->applicant?->email;

        if (blank($email)) {
            return;
        }

        $variables = array_merge([
            'nama_pemohon' => $application->applicant?->full_name ?? '',
            'nomor_pengajuan' => $application->displayNumber(),
            'judul' => $application->title,
            'jenis_layanan' => $application->service?->name ?? $application->type?->label() ?? '',
            'status' => $application->status?->label() ?? '',
        ], $extra);

        $rendered = $this->renderer->render($primaryCode, $variables)
            ?? ($fallbackCode ? $this->renderer->render($fallbackCode, $variables) : null);

        if (! $rendered) {
            return;
        }

        Mail::to($email)->queue(new TemplatedApplicationMail(
            $rendered['subject'],
            $rendered['body'],
            $attachments,
        ));
    }
}
