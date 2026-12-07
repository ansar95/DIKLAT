<?php

namespace App\Livewire\Approvals;

use App\Actions\Approval\DecideApprovalAction;
use App\Http\Requests\Approval\DecideApprovalRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Approval\ApprovalService;
use App\Services\Approval\LetterIssuanceService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApprovalDecision;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app')]
#[Title('Detail Persetujuan')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $applicationId;

    public string $title = 'Persetujuan';

    public string $description = 'Tinjau permohonan dan tetapkan keputusan persetujuan akhir.';

    public bool $showDrawer = false;

    public bool $confirming = false;

    public string $decision = '';

    public string $notes = '';

    public function mount(string $application): void
    {
        $this->applicationId = $application;
        $record = app(ApprovalService::class)->find($application);
        $this->title = 'Persetujuan '.$record->displayNumber();
    }

    public function render(ApprovalService $service)
    {
        $application = $service->find($this->applicationId);

        $verificationSummary = ($application->service?->requirements ?? collect())
            ->map(function ($requirement) use ($application) {
                $doc = $application->documents->firstWhere('service_requirement_id', $requirement->id);

                return [
                    'name' => $requirement->name,
                    'status' => $doc?->verification_status?->label() ?? 'Belum diunggah',
                    'color' => $doc?->verification_status?->color() ?? 'warning',
                    'notes' => $doc?->verification_notes,
                ];
            });

        $timeline = $application->activities->take(15)->map(fn ($activity) => [
            'title' => $activity->type?->label() ?? 'Aktivitas',
            'description' => $activity->description,
            'meta' => ($activity->performer?->name ?? 'Sistem').' · '.$activity->occurred_at?->format('d/m/Y H:i'),
        ])->all();

        return view('livewire.approvals.show', [
            'application' => $application,
            'invoice' => $application->invoice,
            'payment' => $application->paymentSubmission,
            'letter' => $application->issuedLetter,
            'verificationSummary' => $verificationSummary,
            'timeline' => $timeline,
            'canDecide' => $application->status === ApplicationStatus::AwaitingApproval
                && ! $application->issuedLetter,
            'decisionLabel' => $this->decision
                ? ApprovalDecision::tryFrom($this->decision)?->actionLabel()
                : null,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function openDecide(string $decision): void
    {
        $this->decision = $decision;
        $this->notes = '';
        $this->confirming = false;
        $this->showDrawer = true;
        $this->resetValidation();
    }

    public function closeDrawer(): void
    {
        $this->showDrawer = false;
        $this->confirming = false;
        $this->decision = '';
        $this->notes = '';
        $this->resetValidation();
    }

    public function prepareConfirm(): void
    {
        $this->validateFormRequest(DecideApprovalRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->notes ?: null,
        ]);

        $this->confirming = true;
    }

    public function regenerateLetter(LetterIssuanceService $issuanceService): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->isSuperAdmin()
                || $user->hasEffectivePermission('letters.generate')
                || $user->hasEffectivePermission('approvals.approve')
            ),
            403
        );

        $application = app(ApprovalService::class)->find($this->applicationId);
        $letter = $application->issuedLetter;

        if (! $letter) {
            $this->toastError('Surat terbit belum tersedia untuk pengajuan ini.');

            return;
        }

        try {
            $issuanceService->regenerate($letter);
            $this->toastSuccess('Surat berhasil digenerate ulang dengan format terbaru.');
        } catch (Throwable $e) {
            report($e);
            $this->toastError('Gagal generate ulang: '.$e->getMessage());
        }
    }

    public function submit(DecideApprovalAction $action): void
    {
        $validated = $this->validateFormRequest(DecideApprovalRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->notes ?: null,
        ]);

        try {
            $action->execute($this->applicationId, $validated);
            $this->closeDrawer();

            $decision = $validated['decision'] instanceof ApprovalDecision
                ? $validated['decision']
                : ApprovalDecision::from((string) $validated['decision']);

            $message = match ($decision) {
                ApprovalDecision::Approve => 'Permohonan disetujui. Surat izin telah diterbitkan.',
                ApprovalDecision::Reject => 'Permohonan ditolak.',
                default => 'Permohonan dikembalikan ke tahap sebelumnya.',
            };

            $this->toastSuccess($message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }
}
