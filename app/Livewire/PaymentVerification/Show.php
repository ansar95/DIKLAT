<?php

namespace App\Livewire\PaymentVerification;

use App\Actions\Payment\VerifyPaymentAction;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Payment\PaymentVerificationService;
use App\Support\Enums\PaymentSubmissionStatus;
use App\Support\Enums\PaymentVerificationDecision;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Verifikasi Pembayaran')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $submissionId;

    public string $title = 'Verifikasi Pembayaran';

    public string $description = 'Periksa bukti pembayaran dan tetapkan keputusan verifikasi.';

    public bool $showDrawer = false;

    public bool $confirming = false;

    public string $decision = '';

    public string $notes = '';

    public function mount(string $submission): void
    {
        $this->submissionId = $submission;
        $record = app(PaymentVerificationService::class)->find($submission);
        $this->title = 'Verifikasi '.$record->invoice?->invoice_number;
    }

    public function render(PaymentVerificationService $service)
    {
        $submission = $service->find($this->submissionId);
        $application = $submission->application;
        $invoice = $submission->invoice;

        $timeline = ($application?->activities ?? collect())->take(15)->map(fn ($activity) => [
            'title' => $activity->type?->label() ?? ($activity->title ?? 'Aktivitas'),
            'description' => $activity->description,
            'meta' => ($activity->performer?->name ?? 'Sistem').' · '.$activity->occurred_at?->format('d/m/Y H:i'),
        ])->all();

        return view('livewire.payment-verification.show', [
            'submission' => $submission,
            'application' => $application,
            'invoice' => $invoice,
            'canVerify' => $submission->status === PaymentSubmissionStatus::AwaitingVerification
                && filled($submission->proof_path),
            'timeline' => $timeline,
            'decisionLabel' => $this->decision
                ? PaymentVerificationDecision::tryFrom($this->decision)?->label()
                : null,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function openVerify(string $decision): void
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
        $this->validateFormRequest(VerifyPaymentRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->notes ?: null,
        ]);

        $this->confirming = true;
    }

    public function submit(VerifyPaymentAction $action): void
    {
        $validated = $this->validateFormRequest(VerifyPaymentRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->notes ?: null,
        ]);

        try {
            $action->execute($this->submissionId, $validated);
            $this->closeDrawer();

            $decision = $validated['decision'] instanceof PaymentVerificationDecision
                ? $validated['decision']
                : PaymentVerificationDecision::from((string) $validated['decision']);

            $message = match ($decision) {
                PaymentVerificationDecision::Approve => 'Pembayaran disetujui. Status invoice: Lunas.',
                PaymentVerificationDecision::RequestReupload => 'Upload ulang bukti pembayaran telah diminta.',
                PaymentVerificationDecision::Reject => 'Pembayaran ditolak.',
            };

            $this->toastSuccess($message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }
}
