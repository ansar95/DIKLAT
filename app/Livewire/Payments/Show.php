<?php

namespace App\Livewire\Payments;

use App\Actions\Payment\DeletePaymentProofAction;
use App\Actions\Payment\SubmitPaymentProofAction;
use App\Http\Requests\Payment\SubmitPaymentProofRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Payment\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Detail Pembayaran')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public string $invoiceId;

    public string $title = 'Pembayaran';

    public string $description = 'Lihat invoice dan unggah bukti pembayaran.';

    public string $transfer_date = '';

    public string $sender_bank = '';

    public string $sender_account_name = '';

    public string $transfer_amount = '';

    public string $notes = '';

    public $proof = null;

    public bool $removeProof = false;

    public function mount(string $invoice): void
    {
        $this->invoiceId = $invoice;
        $record = app(PaymentService::class)->findInvoice($invoice);
        $this->title = 'Pembayaran '.$record->invoice_number;
        $this->hydrateForm($record);
    }

    public function render(PaymentService $service)
    {
        $invoice = $service->findInvoice($this->invoiceId);
        $application = $invoice->application;
        $submission = $invoice->paymentSubmission;
        $maxKb = (int) config('diklat.payment.proof_max_kb', 2048);

        $timeline = ($application?->activities ?? collect())->take(12)->map(fn ($activity) => [
            'title' => $activity->type?->label() ?? 'Aktivitas',
            'description' => $activity->description,
            'meta' => ($activity->performer?->name ?? 'Sistem').' · '.$activity->occurred_at?->format('d/m/Y H:i'),
        ])->all();

        $reuploadOnly = (bool) ($submission?->allowsReuploadOnly());

        return view('livewire.payments.show', [
            'invoice' => $invoice,
            'application' => $application,
            'submission' => $submission,
            'canUpload' => $invoice->allowsPaymentUpload()
                && in_array($application?->status?->value, [
                    'awaiting_payment',
                    'awaiting_payment_verification',
                    'payment_reupload_required',
                ], true)
                && (! $submission || $submission->isEditable()),
            'reuploadOnly' => $reuploadOnly,
            'hasStoredProof' => filled($submission?->proof_path) && ! $this->removeProof && ! $reuploadOnly,
            'proofMaxMb' => max(1, (int) ceil($maxKb / 1024)),
            'timeline' => $timeline,
            'versions' => $submission?->versions ?? collect(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function updatedProof(): void
    {
        $this->removeProof = false;
    }

    public function clearSelectedProof(): void
    {
        $this->proof = null;
        $this->resetValidation('proof');
    }

    public function markProofForRemoval(): void
    {
        $invoice = app(PaymentService::class)->findInvoice($this->invoiceId);
        if ($invoice->paymentSubmission?->allowsReuploadOnly()) {
            $this->toastWarning('Unggah file pengganti. Versi lama tetap tersimpan sebagai riwayat.');

            return;
        }

        $this->removeProof = true;
        $this->proof = null;
        $this->toastInfo('Bukti pembayaran akan diganti. Unggah file baru sebelum mengirim ulang.');
    }

    public function deleteProof(DeletePaymentProofAction $action): void
    {
        try {
            $invoice = app(PaymentService::class)->findInvoice($this->invoiceId);
            if ($invoice->paymentSubmission?->allowsReuploadOnly()) {
                $this->toastError('Bukti sebelumnya disimpan sebagai riwayat. Unggah file pengganti.');

                return;
            }

            $action->execute($this->invoiceId);
            $this->removeProof = false;
            $this->proof = null;
            $invoice = app(PaymentService::class)->findInvoice($this->invoiceId);
            $this->hydrateForm($invoice);
            $this->toastSuccess('Bukti pembayaran berhasil dihapus.');
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }

    public function submit(SubmitPaymentProofAction $action): void
    {
        $invoice = app(PaymentService::class)->findInvoice($this->invoiceId);
        $reuploadOnly = (bool) ($invoice->paymentSubmission?->allowsReuploadOnly());
        $hasStoredProof = filled($invoice->paymentSubmission?->proof_path) && ! $this->removeProof && ! $reuploadOnly;
        $requiresProof = ! $hasStoredProof || $reuploadOnly;

        if ($requiresProof && ! $this->proof) {
            $this->addError('proof', 'Bukti pembayaran wajib diunggah.');

            return;
        }

        $validated = $this->validateFormRequest(SubmitPaymentProofRequest::class, [
            'transfer_date' => $this->transfer_date,
            'sender_bank' => $this->sender_bank,
            'sender_account_name' => $this->sender_account_name,
            'transfer_amount' => $this->transfer_amount,
            'notes' => $this->notes ?: null,
            'proof' => $this->proof,
            'requires_proof' => $requiresProof,
            'remove_proof' => $this->removeProof,
        ]);

        try {
            $action->execute(
                $this->invoiceId,
                $validated,
                $this->proof,
                $this->removeProof,
            );

            session()->flash('notify', [
                'type' => 'success',
                'title' => 'Bukti pembayaran berhasil dikirim.',
                'message' => 'Status permohonan: Menunggu Verifikasi Pembayaran.',
            ]);

            $this->redirect(route('dashboard'), navigate: true);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }

    protected function hydrateForm($invoice): void
    {
        $submission = $invoice->paymentSubmission;

        $this->transfer_date = $submission?->transfer_date?->format('Y-m-d')
            ?? now()->toDateString();
        $this->sender_bank = (string) ($submission?->sender_bank ?? '');
        $this->sender_account_name = (string) ($submission?->sender_account_name ?? '');
        $this->transfer_amount = $submission
            ? (string) (int) $submission->transfer_amount
            : (string) (int) $invoice->total_amount;
        $this->notes = (string) ($submission?->notes ?? '');
    }
}
