<?php

namespace App\Livewire\Magang\Portal;

use App\Actions\Magang\SubmitMagangPaymentAction;
use App\Http\Requests\Magang\SubmitMagangPaymentRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\Magang\Concerns\BuildsMagangTimeline;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangTagihan;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Invoice magang di portal permohonan: rincian tagihan, unggah bukti pembayaran, dan riwayatnya.
 */
#[Layout('components.layouts.app')]
#[Title('Invoice Magang')]
class Invoice extends Component
{
    use BuildsMagangTimeline;
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public string $title = 'Invoice Magang';

    public string $tagihanId;

    public bool $showUpload = false;

    public $file = null;

    public string $transfer_date = '';

    public string $sender_bank = '';

    public string $sender_name = '';

    public string $transfer_amount = '';

    public string $notes = '';

    public function mount(string $tagihan): void
    {
        $record = MagangTagihan::query()->findOrFail($tagihan);
        Gate::authorize('view', $record);

        $this->tagihanId = $record->id;
        $this->transfer_date = now()->toDateString();
        $this->transfer_amount = (string) (int) round((float) $record->amount);
    }

    public function openUpload(): void
    {
        $tagihan = $this->tagihan();
        Gate::authorize('uploadPayment', $tagihan);

        if (! $tagihan->allowsUpload()) {
            $this->toastError('Bukti pembayaran tidak dapat diunggah pada status "'.$tagihan->status->label().'".');

            return;
        }

        $this->resetValidation();
        $this->showUpload = true;
    }

    public function closeUpload(): void
    {
        $this->showUpload = false;
        $this->reset('file');
        $this->resetValidation();
    }

    public function submit(SubmitMagangPaymentAction $action): void
    {
        Gate::authorize('uploadPayment', $this->tagihan());

        $validated = $this->validateFormRequest(SubmitMagangPaymentRequest::class, [
            'file' => $this->file,
            'transfer_date' => $this->transfer_date,
            'sender_bank' => $this->sender_bank,
            'sender_name' => $this->sender_name,
            'transfer_amount' => $this->transfer_amount,
            'notes' => $this->notes,
        ]);

        $pembayaran = $action->execute($this->tagihanId, $validated);

        $this->closeUpload();
        $this->reset('notes');
        $this->toastSuccess('Bukti pembayaran versi '.$pembayaran->version.' terkirim.', 'Petugas akan memverifikasi pembayaran Anda.');
    }

    public function render()
    {
        $record = MagangTagihan::query()
            ->with([
                'peserta.suratMasuk.campus',
                'peserta.studyProgram',
                'peserta.tagihanAktif',
                'pembayaran',
                'histories',
            ])
            ->findOrFail($this->tagihanId);

        return view('livewire.magang.portal.invoice', [
            'record' => $record,
            'latest' => $record->pembayaran->first(),
            'summary' => $record->peserta->progressSummary(),
            'canUpload' => $record->allowsUpload() && Gate::allows('uploadPayment', $record),
            'timeline' => $this->timelineItems($record->histories->sortByDesc('occurred_at')->values(), showActor: false),
            'proofMimes' => implode(', ', (array) config('diklat.magang.payment.proof_mimes', [])),
            'proofMaxKb' => (int) config('diklat.magang.payment.proof_max_kb', 2048),
        ])->layout('components.layouts.app', ['title' => $this->title.' '.$record->invoice_number]);
    }

    protected function tagihan(): MagangTagihan
    {
        return MagangTagihan::query()->findOrFail($this->tagihanId);
    }
}
