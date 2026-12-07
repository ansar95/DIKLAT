<?php

namespace App\Services\Approval;

use App\DTOs\Approval\ApprovalDecisionData;
use App\Events\Approval\ApplicationApprovalRejected;
use App\Events\Approval\ApplicationApproved;
use App\Events\Approval\ApplicationReturnedToStage;
use App\Models\Application;
use App\Models\ApplicationApproval;
use App\Models\IssuedLetter;
use App\Models\User;
use App\Repositories\ApprovalRepository;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApprovalDecision;
use App\Support\Enums\InvoiceStatus;
use App\Support\Enums\PaymentSubmissionStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApprovalService extends BaseService
{
    public function __construct(
        protected ApprovalRepository $repository,
        protected LetterIssuanceService $letterIssuanceService,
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

    /**
     * @param  array<string, mixed>  $params
     */
    public function listLetters(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateLetters($this->scopeLetterParamsForCurrentUser($params));
    }

    public function find(string $applicationId): Application
    {
        return $this->repository->findApplicationDetailed($applicationId);
    }

    public function findLetter(string $letterId): IssuedLetter
    {
        $letter = $this->repository->findLetterDetailed($letterId);
        $this->assertLetterAccessibleByCurrentUser($letter);

        return $letter;
    }

    public function findLetterByUuid(string $uuid): ?IssuedLetter
    {
        return $this->repository->findLetterByVerificationUuid($uuid);
    }

    public function decide(string $applicationId, ApprovalDecisionData $data): Application
    {
        return DB::transaction(function () use ($applicationId, $data) {
            $application = $this->repository->findApplicationDetailed($applicationId);
            $this->assertApprovable($application);

            if ($data->decision->requiresNote() && blank($data->notes)) {
                throw ValidationException::withMessages([
                    'notes' => 'Alasan wajib diisi untuk keputusan ini.',
                ]);
            }

            $approval = ApplicationApproval::query()->create([
                'application_id' => $application->id,
                'decision' => $data->decision->value,
                'notes' => $data->notes,
                'decided_by' => Auth::id(),
                'decided_at' => now(),
            ]);

            return match ($data->decision) {
                ApprovalDecision::Approve => $this->approve($application, $approval, $data->notes),
                ApprovalDecision::Reject => $this->reject($application, $approval, (string) $data->notes),
                ApprovalDecision::ReturnVerification,
                ApprovalDecision::ReturnTariff,
                ApprovalDecision::ReturnPayment => $this->returnToStage($application, $approval, $data->decision, (string) $data->notes),
            };
        });
    }

    public function resendLetterEmail(string $letterId): IssuedLetter
    {
        return $this->letterIssuanceService->resendEmail($letterId);
    }

    public function markLetterDownloaded(string $letterId): IssuedLetter
    {
        $letter = $this->repository->findLetterDetailed($letterId);
        $this->assertLetterAccessibleByCurrentUser($letter);
        Gate::authorize('download', $letter);

        return $this->letterIssuanceService->markDownloaded($letterId);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function scopeLetterParamsForCurrentUser(array $params): array
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isPemohon()) {
            return $params;
        }

        $params['filters'] = $params['filters'] ?? [];
        $params['filters']['owned_by_user_id'] = $user->id;
        $params['owned_by_user_id'] = $user->id;

        return $params;
    }

    protected function assertLetterAccessibleByCurrentUser(IssuedLetter $letter): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isPemohon()) {
            return;
        }

        $letter->loadMissing('application.applicant');

        if (! $letter->application || ! $letter->application->isOwnedBy($user)) {
            abort(404);
        }
    }

    protected function approve(Application $application, ApplicationApproval $approval, ?string $notes): Application
    {
        $oldStatus = $application->status;
        $newStatus = ApplicationStatus::AwaitingCompletionConfirmation;

        $application->update([
            'status' => $newStatus->value,
        ]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::ApplicationApproved,
            'Permohonan disetujui pada tahap persetujuan akhir.',
            ['status' => $oldStatus?->value],
            ['status' => $newStatus->value, 'notes' => $notes],
        );

        if (filled($notes)) {
            $this->auditService->record(
                $application->fresh(),
                ApplicationActivityType::StatusChanged,
                'Catatan persetujuan: '.$notes,
            );
        }

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::StatusChanged,
            'Status berubah menjadi '.$newStatus->label().'.',
            ['status' => $oldStatus?->value],
            ['status' => $newStatus->value],
        );

        $this->letterIssuanceService->issue($application->fresh(['applicant', 'service']), $approval);

        $application = $this->repository->findApplicationDetailed($application->id);
        event(new ApplicationApproved($application, $approval, $application->issuedLetter));

        return $application;
    }

    protected function reject(Application $application, ApplicationApproval $approval, string $notes): Application
    {
        $oldStatus = $application->status;

        $application->update([
            'status' => ApplicationStatus::Rejected->value,
        ]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::ApplicationRejected,
            'Permohonan ditolak pada tahap persetujuan: '.$notes,
            ['status' => $oldStatus?->value],
            ['status' => ApplicationStatus::Rejected->value],
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::StatusChanged,
            'Status berubah menjadi Ditolak.',
            ['status' => $oldStatus?->value],
            ['status' => ApplicationStatus::Rejected->value],
        );

        $this->mailNotifier->sendApprovalRejected($application->fresh(['applicant', 'service']), $notes);

        $application = $this->repository->findApplicationDetailed($application->id);
        event(new ApplicationApprovalRejected($application, $approval));

        return $application;
    }

    protected function returnToStage(
        Application $application,
        ApplicationApproval $approval,
        ApprovalDecision $decision,
        string $notes,
    ): Application {
        $oldStatus = $application->status;
        $targetStatus = $decision->resultingApplicationStatus();

        match ($decision) {
            ApprovalDecision::ReturnTariff => $this->prepareReturnToTariff($application),
            ApprovalDecision::ReturnPayment => $this->prepareReturnToPayment($application),
            ApprovalDecision::ReturnVerification => $this->prepareReturnToVerification($application),
            default => null,
        };

        $application->update([
            'status' => $targetStatus->value,
        ]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::ApplicationReturned,
            $decision->label().': '.$notes,
            ['status' => $oldStatus?->value],
            ['status' => $targetStatus->value, 'decision' => $decision->value],
        );

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::StatusChanged,
            'Status berubah dari '.($oldStatus?->label() ?? '-').' menjadi '.$targetStatus->label().'.',
            ['status' => $oldStatus?->value],
            ['status' => $targetStatus->value],
        );

        $this->mailNotifier->sendApprovalReturned(
            $application->fresh(['applicant', 'service']),
            $decision,
            $notes,
        );

        $application = $this->repository->findApplicationDetailed($application->id);
        event(new ApplicationReturnedToStage($application, $approval));

        return $application;
    }

    protected function prepareReturnToVerification(Application $application): void
    {
        $application->update([
            'verification_completed_at' => null,
        ]);
    }

    protected function prepareReturnToTariff(Application $application): void
    {
        $invoice = $application->invoice;
        if (! $invoice) {
            return;
        }

        $payment = $invoice->paymentSubmission;
        if ($payment) {
            $payment->versions()->each(function ($version): void {
                $version->forceDelete();
            });
            $payment->forceDelete();
        }

        $invoice->forceDelete();
    }

    protected function prepareReturnToPayment(Application $application): void
    {
        $invoice = $application->invoice;
        $payment = $application->paymentSubmission;

        if ($invoice) {
            $invoice->update([
                'status' => InvoiceStatus::AwaitingPaymentVerification->value,
            ]);
        }

        if ($payment) {
            $payment->update([
                'status' => PaymentSubmissionStatus::AwaitingVerification->value,
                'verification_notes' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);
        }
    }

    protected function assertApprovable(Application $application): void
    {
        if ($application->status !== ApplicationStatus::AwaitingApproval) {
            throw ValidationException::withMessages([
                'status' => 'Permohonan tidak berada pada antrean menunggu persetujuan.',
            ]);
        }

        if ($application->issuedLetter) {
            throw ValidationException::withMessages([
                'letter' => 'Surat untuk permohonan ini sudah diterbitkan.',
            ]);
        }
    }
}
