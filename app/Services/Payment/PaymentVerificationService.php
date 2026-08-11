<?php

namespace App\Services\Payment;

use App\DTOs\Payment\PaymentVerificationData;
use App\Events\Payment\PaymentApproved;
use App\Events\Payment\PaymentRejected;
use App\Events\Payment\PaymentReuploadRequested;
use App\Models\PaymentSubmission;
use App\Repositories\PaymentVerificationRepository;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\InvoiceStatus;
use App\Support\Enums\PaymentSubmissionStatus;
use App\Support\Enums\PaymentVerificationDecision;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentVerificationService extends BaseService
{
    public function __construct(
        protected PaymentVerificationRepository $repository,
        protected ApplicationAuditService $auditService,
        protected ApplicationMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateFiltered($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function forExport(array $params = []): Collection
    {
        return $this->repository->forExport($params);
    }

    public function find(string $submissionId): PaymentSubmission
    {
        return $this->repository->findDetailed($submissionId);
    }

    public function verify(string $submissionId, PaymentVerificationData $data): PaymentSubmission
    {
        return DB::transaction(function () use ($submissionId, $data) {
            $submission = $this->repository->findDetailed($submissionId);
            $this->assertVerifiable($submission);

            if ($data->decision->requiresNote() && blank($data->notes)) {
                throw ValidationException::withMessages([
                    'notes' => 'Catatan wajib diisi untuk keputusan ini.',
                ]);
            }

            return match ($data->decision) {
                PaymentVerificationDecision::Approve => $this->approve($submission, $data->notes),
                PaymentVerificationDecision::RequestReupload => $this->requestReupload($submission, (string) $data->notes),
                PaymentVerificationDecision::Reject => $this->reject($submission, (string) $data->notes),
            };
        });
    }

    protected function approve(PaymentSubmission $submission, ?string $notes): PaymentSubmission
    {
        $application = $submission->application;
        $invoice = $submission->invoice;
        $oldAppStatus = $application->status;
        $oldInvoiceStatus = $invoice->status;
        $oldPaymentStatus = $submission->status;

        $submission->update([
            'status' => PaymentSubmissionStatus::Approved->value,
            'verification_notes' => $notes,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        $invoice->update([
            'status' => InvoiceStatus::Paid->value,
        ]);

        $application->update([
            'status' => ApplicationStatus::AwaitingApproval->value,
        ]);

        $submission = $submission->fresh([
            'invoice.bankAccount',
            'application.applicant',
            'application.service',
            'application.activities.performer',
            'applicant',
            'verifier',
            'versions',
        ]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentVerified,
            'Pembayaran diverifikasi oleh petugas.',
            ['payment_status' => $oldPaymentStatus?->value],
            ['payment_status' => PaymentSubmissionStatus::Approved->value],
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentApproved,
            'Pembayaran disetujui. Invoice dinyatakan lunas.',
            [
                'status' => $oldAppStatus?->value,
                'invoice_status' => $oldInvoiceStatus?->value,
            ],
            [
                'status' => ApplicationStatus::AwaitingApproval->value,
                'invoice_status' => InvoiceStatus::Paid->value,
            ],
        );

        if (filled($notes)) {
            $this->auditService->record(
                $application->fresh(),
                ApplicationActivityType::PaymentVerificationNoteAdded,
                'Catatan verifikasi pembayaran: '.$notes,
            );
        }

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::StatusChanged,
            'Status berubah menjadi Menunggu Persetujuan.',
            ['status' => $oldAppStatus?->value],
            ['status' => ApplicationStatus::AwaitingApproval->value],
        );

        $this->mailNotifier->sendPaymentApproved($submission->application, $submission);
        event(new PaymentApproved($submission));

        return $submission;
    }

    protected function requestReupload(PaymentSubmission $submission, string $notes): PaymentSubmission
    {
        $application = $submission->application;
        $invoice = $submission->invoice;
        $oldAppStatus = $application->status;
        $oldPaymentStatus = $submission->status;

        $submission->update([
            'status' => PaymentSubmissionStatus::ReuploadRequired->value,
            'verification_notes' => $notes,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        if ($invoice->status !== InvoiceStatus::AwaitingPaymentVerification) {
            $invoice->update([
                'status' => InvoiceStatus::AwaitingPaymentVerification->value,
            ]);
        }

        $application->update([
            'status' => ApplicationStatus::PaymentReuploadRequired->value,
        ]);

        $submission = $submission->fresh([
            'invoice.bankAccount',
            'application.applicant',
            'application.service',
            'application.activities.performer',
            'applicant',
            'verifier',
            'versions',
        ]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentVerified,
            'Pembayaran diverifikasi — diminta upload ulang.',
            ['payment_status' => $oldPaymentStatus?->value],
            ['payment_status' => PaymentSubmissionStatus::ReuploadRequired->value],
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentReuploadRequested,
            'Upload ulang bukti pembayaran diminta: '.$notes,
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentVerificationNoteAdded,
            'Catatan verifikasi pembayaran: '.$notes,
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::StatusChanged,
            'Status berubah dari '.($oldAppStatus?->label() ?? '-').' menjadi Perlu Upload Ulang Bukti Pembayaran.',
            ['status' => $oldAppStatus?->value],
            ['status' => ApplicationStatus::PaymentReuploadRequired->value],
        );

        $this->mailNotifier->sendPaymentReuploadRequested($submission->application, $submission);
        event(new PaymentReuploadRequested($submission));

        return $submission;
    }

    protected function reject(PaymentSubmission $submission, string $notes): PaymentSubmission
    {
        $application = $submission->application;
        $invoice = $submission->invoice;
        $oldAppStatus = $application->status;
        $oldInvoiceStatus = $invoice->status;
        $oldPaymentStatus = $submission->status;

        $submission->update([
            'status' => PaymentSubmissionStatus::Rejected->value,
            'verification_notes' => $notes,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        $invoice->update([
            'status' => InvoiceStatus::Cancelled->value,
        ]);

        $application->update([
            'status' => ApplicationStatus::Rejected->value,
        ]);

        $submission = $submission->fresh([
            'invoice.bankAccount',
            'application.applicant',
            'application.service',
            'application.activities.performer',
            'applicant',
            'verifier',
            'versions',
        ]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentVerified,
            'Pembayaran diverifikasi — ditolak.',
            ['payment_status' => $oldPaymentStatus?->value],
            ['payment_status' => PaymentSubmissionStatus::Rejected->value],
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentRejected,
            'Pembayaran ditolak: '.$notes,
            [
                'status' => $oldAppStatus?->value,
                'invoice_status' => $oldInvoiceStatus?->value,
            ],
            [
                'status' => ApplicationStatus::Rejected->value,
                'invoice_status' => InvoiceStatus::Cancelled->value,
            ],
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::PaymentVerificationNoteAdded,
            'Catatan verifikasi pembayaran: '.$notes,
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::StatusChanged,
            'Status berubah menjadi Ditolak.',
            ['status' => $oldAppStatus?->value],
            ['status' => ApplicationStatus::Rejected->value],
        );

        $this->mailNotifier->sendPaymentRejected($submission->application, $submission);
        event(new PaymentRejected($submission));

        return $submission;
    }

    protected function assertVerifiable(PaymentSubmission $submission): void
    {
        if ($submission->status !== PaymentSubmissionStatus::AwaitingVerification) {
            throw ValidationException::withMessages([
                'status' => 'Pembayaran ini tidak dalam antrean menunggu verifikasi.',
            ]);
        }

        if (blank($submission->proof_path)) {
            throw ValidationException::withMessages([
                'proof' => 'Bukti pembayaran belum tersedia untuk diverifikasi.',
            ]);
        }

        $appStatus = $submission->application?->status;
        if ($appStatus !== ApplicationStatus::AwaitingPaymentVerification) {
            throw ValidationException::withMessages([
                'status' => 'Status permohonan tidak memungkinkan verifikasi pembayaran.',
            ]);
        }
    }
}
