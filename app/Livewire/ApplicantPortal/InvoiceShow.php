<?php

namespace App\Livewire\ApplicantPortal;

use App\Livewire\Concerns\WithPageMeta;
use App\Models\Applicant;
use App\Models\Invoice;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Invoice Pemohon')]
class InvoiceShow extends Component
{
    use WithPageMeta;

    public string $applicantId;

    public string $invoiceId;

    public string $title = 'Invoice';

    public string $description = 'Informasi tagihan dan status pembayaran permohonan.';

    public function mount(string $applicant, string $invoice): void
    {
        $this->applicantId = $applicant;
        $this->invoiceId = $invoice;

        $invoiceModel = Invoice::query()
            ->with(['application.service', 'bankAccount', 'tariff'])
            ->whereKey($invoice)
            ->whereHas('application', fn ($q) => $q->where('applicant_id', $applicant))
            ->firstOrFail();

        $this->title = 'Invoice '.$invoiceModel->invoice_number;
    }

    public function render()
    {
        $applicant = Applicant::query()->findOrFail($this->applicantId);

        $invoice = Invoice::query()
            ->with(['application.service', 'application.applicant', 'bankAccount', 'tariff'])
            ->whereKey($this->invoiceId)
            ->whereHas('application', fn ($q) => $q->where('applicant_id', $applicant->id))
            ->firstOrFail();

        return view('livewire.applicant-portal.invoice-show', [
            'applicant' => $applicant,
            'invoice' => $invoice,
            'application' => $invoice->application,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
