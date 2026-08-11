<?php

namespace App\Services\Payment;

use App\DTOs\Payment\PaymentSubmissionData;
use App\Events\Payment\PaymentProofDeleted;
use App\Events\Payment\PaymentProofSubmitted;
use App\Models\Invoice;
use App\Models\PaymentProofVersion;
use App\Models\PaymentSubmission;
use App\Repositories\PaymentRepository;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\InvoiceStatus;
use App\Support\Enums\PaymentSubmissionStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentService extends BaseService
{
    public function __construct(
        protected PaymentRepository $repository,
        protected ApplicationAuditService $auditService,
        protected ApplicationMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function listAwaiting(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateAwaiting($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function listHistory(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateHistory($params);
    }

    public function findInvoice(string $invoiceId): Invoice
    {
        return $this->repository->findInvoiceDetailed($invoiceId);
    }

    public function findSubmission(string $submissionId): PaymentSubmission
    {
        return $this->repository->findSubmissionDetailed($submissionId);
    }

    public function submit(
        string $invoiceId,
        PaymentSubmissionData $data,
        ?UploadedFile $proof = null,
        bool $removeProof = false,
    ): PaymentSubmission {
        $result = DB::transaction(function () use ($invoiceId, $data, $proof, $removeProof) {
            $invoice = $this->repository->findInvoiceDetailed($invoiceId);
            $this->assertPayable($invoice);

            $existing = $invoice->paymentSubmission;
            $isUpdate = (bool) $existing;
            $isReuploadOnly = $existing?->allowsReuploadOnly() ?? false;

            if ($isReuploadOnly && ! $proof) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti pembayaran baru wajib diunggah untuk mengganti file sebelumnya.',
                ]);
            }

            $willHaveProof = (bool) $proof
                || (! $removeProof && filled($existing?->proof_path));

            if (! $willHaveProof) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti pembayaran wajib diunggah.',
                ]);
            }

            $proofPath = $existing?->proof_path;
            $proofName = $existing?->proof_original_name;
            $proofMime = $existing?->proof_mime_type;
            $proofSize = $existing?->proof_size;
            $proofReplaced = false;
            $nextVersion = (int) ($existing?->current_version ?? 1);

            if ($proof) {
                $this->assertProofFile($proof);

                if ($existing && filled($existing->proof_path)) {
                    $this->archiveCurrentProof($existing, $isReuploadOnly ? 'reupload' : 'replaced');
                    $nextVersion = (int) $existing->current_version + 1;
                    $proofReplaced = true;
                }

                $proofPath = $proof->store('payments/'.$invoice->id, 'public');
                $proofName = $proof->getClientOriginalName();
                $proofMime = $proof->getClientMimeType();
                $proofSize = $proof->getSize() ?: null;
            }

            $payload = [
                'invoice_id' => $invoice->id,
                'application_id' => $invoice->application_id,
                'applicant_id' => $invoice->application->applicant_id,
                'proof_path' => $proofPath,
                'proof_original_name' => $proofName,
                'proof_mime_type' => $proofMime,
                'proof_size' => $proofSize,
                'status' => PaymentSubmissionStatus::AwaitingVerification->value,
                'verification_notes' => null,
                'verified_by' => null,
                'verified_at' => null,
                'current_version' => $nextVersion,
                'submitted_at' => now(),
            ];

            if ($isReuploadOnly && $existing) {
                $payload = array_merge($payload, [
                    'transfer_date' => $existing->transfer_date?->toDateString(),
                    'sender_bank' => $existing->sender_bank,
                    'sender_account_name' => $existing->sender_account_name,
                    'transfer_amount' => $existing->transfer_amount,
                    'notes' => $existing->notes,
                ]);
            } else {
                $payload = array_merge($payload, $data->toArray());
            }

            if ($existing) {
                $before = $existing->only([
                    'transfer_date',
                    'sender_bank',
                    'sender_account_name',
                    'transfer_amount',
                    'notes',
                    'proof_path',
                    'status',
                    'current_version',
                ]);
                $existing->update($payload);
                $submission = $existing->fresh(['invoice', 'application', 'applicant', 'versions']);

                if (! $isReuploadOnly) {
                    $this->auditService->record(
                        $invoice->application,
                        ApplicationActivityType::PaymentConfirmationUpdated,
                        'Data konfirmasi pembayaran diperbarui.',
                        $before,
                        $submission->only([
                            'transfer_date',
                            'sender_bank',
                            'sender_account_name',
                            'transfer_amount',
                            'notes',
                            'proof_path',
                        ]),
                    );
                }

                if ($proofReplaced || $proof) {
                    $this->auditService->record(
                        $invoice->application,
                        ApplicationActivityType::PaymentProofReplaced,
                        'Bukti pembayaran diganti (versi '.$submission->current_version.'): '.$submission->proof_original_name,
                    );
                }
            } else {
                $submission = PaymentSubmission::query()->create($payload);

                $this->auditService->record(
                    $invoice->application,
                    ApplicationActivityType::PaymentProofUploaded,
                    'Bukti pembayaran diunggah: '.$submission->proof_original_name
                        .' ('.$submission->formattedAmount().').',
                    null,
                    [
                        'payment_submission_id' => $submission->id,
                        'transfer_amount' => $submission->transfer_amount,
                        'transfer_date' => $submission->transfer_date?->toDateString(),
                    ],
                );
            }

            $application = $invoice->application;
            $oldAppStatus = $application->status;
            $oldInvoiceStatus = $invoice->status;

            if ($invoice->status !== InvoiceStatus::AwaitingPaymentVerification) {
                $invoice->update([
                    'status' => InvoiceStatus::AwaitingPaymentVerification->value,
                ]);
            }

            if ($application->status !== ApplicationStatus::AwaitingPaymentVerification) {
                $application->update([
                    'status' => ApplicationStatus::AwaitingPaymentVerification->value,
                ]);

                $this->auditService->record(
                    $application->fresh(),
                    ApplicationActivityType::StatusChanged,
                    'Status berubah dari '.($oldAppStatus?->label() ?? '-').' menjadi Menunggu Verifikasi Pembayaran.',
                    ['status' => $oldAppStatus?->value, 'invoice_status' => $oldInvoiceStatus?->value],
                    [
                        'status' => ApplicationStatus::AwaitingPaymentVerification->value,
                        'invoice_status' => InvoiceStatus::AwaitingPaymentVerification->value,
                    ],
                );
            }

            $submission = $submission->fresh([
                'invoice.bankAccount',
                'application.applicant',
                'application.service',
                'applicant',
                'versions',
            ]);

            $shouldNotify = ! $isUpdate || (bool) $proof;

            return compact('submission', 'shouldNotify');
        });

        /** @var PaymentSubmission $submission */
        $submission = $result['submission'];

        if ($result['shouldNotify']) {
            try {
                $this->mailNotifier->sendPaymentProofReceived($submission->application, $submission);
            } catch (\Throwable) {
                // Notification must not roll back a successful payment submission.
            }
        }

        event(new PaymentProofSubmitted($submission));

        return $submission;
    }

    public function deleteProof(string $invoiceId): PaymentSubmission
    {
        return DB::transaction(function () use ($invoiceId) {
            $invoice = $this->repository->findInvoiceDetailed($invoiceId);
            $submission = $invoice->paymentSubmission;

            if (! $submission) {
                throw ValidationException::withMessages([
                    'proof' => 'Belum ada bukti pembayaran yang dapat dihapus.',
                ]);
            }

            if ($submission->allowsReuploadOnly()) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti sebelumnya disimpan sebagai riwayat. Unggah file pengganti tanpa menghapus versi lama.',
                ]);
            }

            if (! $submission->isEditable() || ! $invoice->allowsPaymentUpload()) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti pembayaran tidak dapat dihapus setelah diverifikasi.',
                ]);
            }

            if (filled($submission->proof_path)) {
                $this->archiveCurrentProof($submission, 'deleted_before_verification');
                $submission->update([
                    'current_version' => (int) $submission->current_version + 1,
                ]);
            }

            $submission->update([
                'proof_path' => null,
                'proof_original_name' => null,
                'proof_mime_type' => null,
                'proof_size' => null,
            ]);

            $this->auditService->record(
                $invoice->application,
                ApplicationActivityType::PaymentProofDeleted,
                'Bukti pembayaran dihapus sebelum verifikasi (versi lama tetap tersimpan).',
            );

            $submission = $submission->fresh(['invoice', 'application', 'applicant', 'versions']);
            event(new PaymentProofDeleted($submission));

            return $submission;
        });
    }

    protected function archiveCurrentProof(PaymentSubmission $submission, string $reason): void
    {
        if (blank($submission->proof_path)) {
            return;
        }

        PaymentProofVersion::query()->create([
            'payment_submission_id' => $submission->id,
            'version_number' => (int) ($submission->current_version ?: 1),
            'transfer_date' => $submission->transfer_date,
            'sender_bank' => $submission->sender_bank,
            'sender_account_name' => $submission->sender_account_name,
            'transfer_amount' => $submission->transfer_amount,
            'notes' => $submission->notes,
            'proof_path' => $submission->proof_path,
            'proof_original_name' => $submission->proof_original_name,
            'proof_mime_type' => $submission->proof_mime_type,
            'proof_size' => $submission->proof_size,
            'archived_reason' => $reason,
            'uploaded_at' => $submission->submitted_at ?? now(),
        ]);
    }

    protected function assertPayable(Invoice $invoice): void
    {
        if (! $invoice->allowsPaymentUpload()) {
            throw ValidationException::withMessages([
                'invoice' => 'Invoice ini tidak dapat menerima unggahan bukti pembayaran.',
            ]);
        }

        $appStatus = $invoice->application?->status;
        if (! in_array($appStatus, [
            ApplicationStatus::AwaitingPayment,
            ApplicationStatus::AwaitingPaymentVerification,
            ApplicationStatus::PaymentReuploadRequired,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status permohonan tidak memungkinkan unggah bukti pembayaran.',
            ]);
        }

        $submission = $invoice->paymentSubmission;
        if ($submission && ! $submission->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Bukti pembayaran tidak dapat diubah pada status saat ini.',
            ]);
        }
    }

    protected function assertProofFile(UploadedFile $file): void
    {
        $mimes = config('diklat.payment.proof_mimes', ['jpg', 'jpeg', 'png', 'pdf']);
        $maxKb = (int) config('diklat.payment.proof_max_kb', 2048);
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, $mimes, true)) {
            throw ValidationException::withMessages([
                'proof' => 'Format bukti pembayaran harus JPG, JPEG, PNG, atau PDF.',
            ]);
        }

        if ($file->getSize() > ($maxKb * 1024)) {
            throw ValidationException::withMessages([
                'proof' => 'Ukuran bukti pembayaran melebihi batas '.$maxKb.' KB.',
            ]);
        }
    }
}
