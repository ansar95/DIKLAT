<?php

namespace Tests\Feature\Payment;

use App\Livewire\Payments\History;
use App\Livewire\Payments\Index;
use App\Livewire\Payments\Show;
use App\Livewire\Tariff\Show as TariffShow;
use App\Mail\TemplatedApplicationMail;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\Master\BankAccount;
use App\Models\Master\EmailTemplate;
use App\Models\Master\Service;
use App\Models\Master\Tariff;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\InvoiceStatus;
use App\Support\Enums\PaymentSubmissionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentSubmissionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{application: Application}
     */
    protected function seedUnpaidInvoice(): array
    {
        Mail::fake();

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_INVOICE_ISSUED'],
            [
                'name' => 'Invoice',
                'subject' => 'Invoice {{nomor_invoice}}',
                'body' => '<p>{{nama_pemohon}}</p>',
                'is_active' => true,
            ],
        );

        EmailTemplate::query()->updateOrCreate(
            ['code' => 'APP_PAYMENT_SUBMITTED'],
            [
                'name' => 'Payment Submitted',
                'subject' => 'Bukti {{nomor_invoice}} diterima',
                'body' => '<p>{{nama_pemohon}} — {{nominal_transfer}}</p>',
                'is_active' => true,
            ],
        );

        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create(['code' => 'PEN']);
        $tariff = Tariff::factory()->create([
            'service_id' => $service->id,
            'amount' => 250000,
            'is_active' => true,
            'effective_date' => now()->subDay()->toDateString(),
        ]);
        $bank = BankAccount::factory()->create([
            'is_active' => true,
            'is_default' => true,
        ]);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'status' => ApplicationStatus::AwaitingTariff,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0300',
            'submitted_at' => now()->subDays(2),
            'verification_completed_at' => now()->subDay(),
            'title' => 'Penelitian Pembayaran',
        ]);

        Livewire::test(TariffShow::class, ['application' => $application->id])
            ->set('tariff_id', $tariff->id)
            ->set('bank_account_id', $bank->id)
            ->set('base_amount', '250000')
            ->set('final_base_amount', '250000')
            ->call('prepareConfirm')
            ->call('submit');

        return ['application' => $application->fresh(['invoice', 'applicant'])];
    }

    public function test_payment_awaiting_index_renders(): void
    {
        ['application' => $application] = $this->seedUnpaidInvoice();

        $this->get(route('payments.awaiting'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee($application->invoice->invoice_number);
    }

    public function test_applicant_can_upload_payment_proof(): void
    {
        Storage::fake('public');
        Mail::fake();

        ['application' => $application] = $this->seedUnpaidInvoice();
        $invoice = $application->invoice;

        $file = UploadedFile::fake()->image('bukti-bayar.jpg', 600, 400);

        Livewire::test(Show::class, ['invoice' => $invoice->id])
            ->set('transfer_date', now()->toDateString())
            ->set('sender_bank', 'BRI')
            ->set('sender_account_name', 'Budi Santoso')
            ->set('transfer_amount', '250000')
            ->set('notes', 'Transfer pagi')
            ->set('proof', $file)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $application->refresh();
        $invoice->refresh();

        $this->assertSame(ApplicationStatus::AwaitingPaymentVerification, $application->status);
        $this->assertSame(InvoiceStatus::AwaitingPaymentVerification, $invoice->status);
        $this->assertNotNull($invoice->paymentSubmission);
        $this->assertSame(PaymentSubmissionStatus::AwaitingVerification, $invoice->paymentSubmission->status);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'payment_proof_uploaded',
        ]);

        Mail::assertQueued(TemplatedApplicationMail::class);
        Storage::disk('public')->assertExists($invoice->paymentSubmission->proof_path);
    }

    public function test_transfer_date_cannot_be_future(): void
    {
        Storage::fake('public');

        ['application' => $application] = $this->seedUnpaidInvoice();

        Livewire::test(Show::class, ['invoice' => $application->invoice->id])
            ->set('transfer_date', now()->addDay()->toDateString())
            ->set('sender_bank', 'BRI')
            ->set('sender_account_name', 'Budi')
            ->set('transfer_amount', '250000')
            ->set('proof', UploadedFile::fake()->image('bukti.png'))
            ->call('submit')
            ->assertHasErrors(['transfer_date']);
    }

    public function test_proof_is_required_on_first_submit(): void
    {
        ['application' => $application] = $this->seedUnpaidInvoice();

        Livewire::test(Show::class, ['invoice' => $application->invoice->id])
            ->set('transfer_date', now()->toDateString())
            ->set('sender_bank', 'BRI')
            ->set('sender_account_name', 'Budi')
            ->set('transfer_amount', '250000')
            ->call('submit')
            ->assertHasErrors(['proof']);
    }

    public function test_applicant_can_replace_and_delete_proof_before_verification(): void
    {
        Storage::fake('public');
        Mail::fake();

        ['application' => $application] = $this->seedUnpaidInvoice();
        $invoiceId = $application->invoice->id;

        Livewire::test(Show::class, ['invoice' => $invoiceId])
            ->set('transfer_date', now()->toDateString())
            ->set('sender_bank', 'BRI')
            ->set('sender_account_name', 'Budi')
            ->set('transfer_amount', '250000')
            ->set('proof', UploadedFile::fake()->image('awal.jpg'))
            ->call('submit')
            ->assertHasNoErrors();

        $oldPath = $application->fresh()->invoice->paymentSubmission->proof_path;

        Livewire::test(Show::class, ['invoice' => $invoiceId])
            ->set('transfer_date', now()->toDateString())
            ->set('sender_bank', 'BCA')
            ->set('sender_account_name', 'Budi Santoso')
            ->set('transfer_amount', '250000')
            ->set('proof', UploadedFile::fake()->create('ganti.pdf', 120, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'payment_proof_replaced',
        ]);

        Storage::disk('public')->assertExists($oldPath);

        $replacedPath = $application->fresh()->invoice->paymentSubmission->proof_path;

        Livewire::test(Show::class, ['invoice' => $invoiceId])
            ->call('deleteProof')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'payment_proof_deleted',
        ]);
        $this->assertNull($application->fresh()->invoice->paymentSubmission->proof_path);
        Storage::disk('public')->assertExists($replacedPath);
    }

    public function test_payment_history_lists_submissions(): void
    {
        Storage::fake('public');
        Mail::fake();

        ['application' => $application] = $this->seedUnpaidInvoice();

        Livewire::test(Show::class, ['invoice' => $application->invoice->id])
            ->set('transfer_date', now()->toDateString())
            ->set('sender_bank', 'BRI')
            ->set('sender_account_name', 'Budi')
            ->set('transfer_amount', '250000')
            ->set('proof', UploadedFile::fake()->image('bukti.jpg'))
            ->call('submit');

        $this->get(route('payments.history'))
            ->assertOk()
            ->assertSeeLivewire(History::class)
            ->assertSee($application->invoice->invoice_number);
    }

    public function test_portal_invoice_redirects_to_payments_show(): void
    {
        ['application' => $application] = $this->seedUnpaidInvoice();
        $invoice = $application->invoice;

        $this->get(route('applicant-portal.invoice', [
            'applicant' => $application->applicant_id,
            'invoice' => $invoice->id,
        ]))
            ->assertRedirect(route('payments.show', $invoice));
    }
}
