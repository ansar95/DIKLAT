<?php

namespace App\Livewire\Magang\Tagihan;

use App\Actions\Magang\CancelMagangInvoiceAction;
use App\Actions\Magang\VerifyMagangPaymentAction;
use App\Http\Requests\Magang\CancelMagangInvoiceRequest;
use App\Http\Requests\Magang\VerifyMagangPaymentRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Magang\Concerns\BuildsMagangTimeline;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangTagihan;
use App\Services\Magang\MagangPaymentService;
use App\Support\Enums\MagangPembayaranStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Detail tagihan magang untuk petugas: invoice, bukti pembayaran, verifikasi, dan pembatalan.
 */
#[Layout('components.layouts.app')]
#[Title('Tagihan Magang')]
class Show extends Component
{
    use BuildsMagangTimeline;
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Tagihan Magang';

    public string $tagihanId;

    #[Url(as: 'dari')]
    public string $from = '';

    public bool $showCancel = false;

    public string $cancelReason = '';

    public bool $showDecision = false;

    public string $decision = '';

    public string $decisionNotes = '';

    public function mount(string $tagihan, MagangPaymentService $service): void
    {
        Gate::authorize('viewAny', MagangTagihan::class);

        $this->tagihanId = $service->find($tagihan)->id;
    }

    public function openCancel(): void
    {
        $tagihan = $this->tagihan();
        Gate::authorize('cancel', $tagihan);

        if (! $tagihan->isCancellable()) {
            $this->toastError('Invoice dengan status "'.$tagihan->status->label().'" tidak dapat dibatalkan.');

            return;
        }

        $this->cancelReason = '';
        $this->resetValidation();
        $this->showCancel = true;
    }

    public function closeCancel(): void
    {
        $this->showCancel = false;
        $this->reset('cancelReason');
        $this->resetValidation();
    }

    public function submitCancel(CancelMagangInvoiceAction $action): void
    {
        $tagihan = $this->tagihan();
        Gate::authorize('cancel', $tagihan);

        $validated = $this->validateFormRequest(CancelMagangInvoiceRequest::class, ['reason' => $this->cancelReason]);
        $action->execute($this->tagihanId, $validated['reason']);

        $this->closeCancel();
        $this->toastSuccess('Invoice '.$tagihan->invoice_number.' dibatalkan.');

        if (Gate::allows('determine', MagangTagihan::class)) {
            $this->redirect(route('magang.tarif.create', $tagihan->peserta_id), navigate: true);
        }
    }

    public function openDecision(string $decision): void
    {
        if (! in_array(MagangPembayaranStatus::tryFrom($decision), MagangPembayaranStatus::decisions(), true)) {
            return;
        }

        $tagihan = $this->tagihan();
        Gate::authorize('verifyPayment', $tagihan);

        if ($tagihan->status !== MagangTagihanStatus::AwaitingVerification) {
            $this->toastError('Tidak ada bukti pembayaran yang menunggu verifikasi.');

            return;
        }

        $this->decision = $decision;
        $this->decisionNotes = '';
        $this->resetValidation();
        $this->showDecision = true;
    }

    public function closeDecision(): void
    {
        $this->showDecision = false;
        $this->reset('decision', 'decisionNotes');
        $this->resetValidation();
    }

    public function submitDecision(VerifyMagangPaymentAction $action): void
    {
        Gate::authorize('verifyPayment', $this->tagihan());

        $validated = $this->validateFormRequest(VerifyMagangPaymentRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->decisionNotes,
        ]);

        $record = $action->execute($this->tagihanId, $validated);

        $this->closeDecision();
        $this->toastSuccess('Status pembayaran diperbarui menjadi "'.$record->status->label().'".');
    }

    public function render(MagangPaymentService $service)
    {
        $record = $service->find($this->tagihanId);
        $latest = $record->pembayaran->first();

        return view('livewire.magang.tagihan.show', [
            'record' => $record,
            'latest' => $latest,
            'summary' => $record->peserta->progressSummary(),
            'timeline' => $this->timelineItems($record->histories->sortByDesc('occurred_at')->values()),
            'canVerify' => Gate::allows('verifyPayment', $record) && $record->status === MagangTagihanStatus::AwaitingVerification,
            'canCancel' => $record->isCancellable() && Gate::allows('cancel', $record),
            'fromPayments' => $this->from === 'pembayaran',
        ])->layout('components.layouts.app', ['title' => $this->title.' '.$record->invoice_number]);
    }

    protected function tagihan(): MagangTagihan
    {
        return MagangTagihan::query()->findOrFail($this->tagihanId);
    }
}
