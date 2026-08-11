<?php

namespace Tests\Feature\Payment;

use App\Livewire\PaymentVerification\Index;
use App\Livewire\PaymentVerification\Show as PaymentVerificationShow;
use App\Livewire\Payments\Show as PaymentShow;
use App\Livewire\Tariff\Show as TariffShow;
use App\Mail\TemplatedApplicationMail;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\Master\BankAccount;
use App\Models\Master\EmailTemplate;
use App\Models\Master\Service;
use App\Models\Master\Tariff;
use App\Models\PaymentProofVersion;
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

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function seedEmailTemplates(): void
    {
        foreach ([
            'APP_INVOICE_ISSUED' => 'Invoice {{nomor_invoice}}',
            'APP_PAYMENT_SUBMITTED' => 'Bukti {{nomor_invoice}}',
            'APP_PAYMENT_APPROVED' => 'Disetujui {{nomor_invoice}}',
            'APP_PAYMENT_REUPLOAD' => 'Upload ulang {{nomor_invoice}}',
            'APP_PAYMENT_REJECTED' => 'Ditolak {{nomor_invoice}}',
        ] as $code => $subject) {
            EmailTemplate::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $code,
                    'subject' => $subject,
                    'body' => '<p>{{nama_pemohon}} {{catatan_verifikasi}}</p>',
                    'is_active' => true,
                ],
            );
        }
    }

    protected function seedAwaitingPaymentVerification(): Application
    {
        Mail::fake();
        Storage::fake('public');
        $this->seedEmailTemplates();

        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create(['code' => 'PEN']);
        $tariff = Tariff::factory()->create([
            'service_id' => $service->id,
            'amount' => 250000,
            'is_active' => true,
            'effective_date' => now()->subDay()->toDateString(),
        ]);
        $bank = BankAccount::factory()->create(['is_active' => true, 'is_default' => true]);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'status' => ApplicationStatus::AwaitingTariff,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0400',
            'submitted_at' => now()->subDays(2),
            'verification_completed_at' => now()->subDay(),
            'title' => 'Penelitian Verifikasi Bayar',
        ]);

        Livewire::test(TariffShow::class, ['application' => $application->id])
            ->set('tariff_id', $tariff->id)
            ->set('bank_account_id', $bank->id)
            ->set('base_amount', '250000')
            ->set('final_base_amount', '250000')
            ->call('prepareConfirm')
            ->call('submit');

        $invoice = $application->fresh()->invoice;

        Livewire::test(PaymentShow::class, ['invoice' => $invoice->id])
            ->set('transfer_date', now()->toDateString())
            ->set('sender_bank', 'BRI')
            ->set('sender_account_name', 'Budi Santoso')
            ->set('transfer_amount', '250000')
            ->set('proof', UploadedFile::fake()->image('bukti.jpg'))
            ->call('submit')
            ->assertHasNoErrors();

        return $application->fresh(['invoice.paymentSubmission', 'applicant']);
    }

    public function test_verification_index_renders_awaiting_queue(): void
    {
        $application = $this->seedAwaitingPaymentVerification();

        $this->get(route('payment-verification.awaiting'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee($application->invoice->invoice_number);
    }

    public function test_officer_can_approve_payment(): void
    {
        Mail::fake();
        $application = $this->seedAwaitingPaymentVerification();
        $submission = $application->invoice->paymentSubmission;

        Livewire::test(PaymentVerificationShow::class, ['submission' => $submission->id])
            ->call('openVerify', 'approve')
            ->set('notes', 'Nominal sesuai.')
            ->call('prepareConfirm')
            ->assertHasNoErrors()
            ->call('submit')
            ->assertHasNoErrors();

        $application->refresh();
        $submission->refresh();

        $this->assertSame(ApplicationStatus::AwaitingApproval, $application->status);
        $this->assertSame(InvoiceStatus::Paid, $application->invoice->status);
        $this->assertSame(PaymentSubmissionStatus::Approved, $submission->status);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'payment_approved',
        ]);
        Mail::assertQueued(TemplatedApplicationMail::class);
    }

    public function test_reupload_requires_notes_and_keeps_old_file_on_replace(): void
    {
        Mail::fake();
        Storage::fake('public');

        $application = $this->seedAwaitingPaymentVerification();
        $submission = $application->invoice->paymentSubmission;
        $oldPath = $submission->proof_path;

        Livewire::test(PaymentVerificationShow::class, ['submission' => $submission->id])
            ->call('openVerify', 'request_reupload')
            ->set('notes', '')
            ->call('prepareConfirm')
            ->assertHasErrors(['notes']);

        Livewire::test(PaymentVerificationShow::class, ['submission' => $submission->id])
            ->call('openVerify', 'request_reupload')
            ->set('notes', 'Bukti transfer tidak terbaca.')
            ->call('prepareConfirm')
            ->call('submit')
            ->assertHasNoErrors();

        $application->refresh();
        $submission->refresh();

        $this->assertSame(ApplicationStatus::PaymentReuploadRequired, $application->status);
        $this->assertSame(PaymentSubmissionStatus::ReuploadRequired, $submission->status);

        Livewire::test(PaymentShow::class, ['invoice' => $application->invoice->id])
            ->set('proof', UploadedFile::fake()->image('bukti-baru.png'))
            ->call('submit')
            ->assertHasNoErrors();

        $submission->refresh();
        $this->assertSame(PaymentSubmissionStatus::AwaitingVerification, $submission->status);
        $this->assertSame(ApplicationStatus::AwaitingPaymentVerification, $application->fresh()->status);
        $this->assertNotSame($oldPath, $submission->proof_path);
        Storage::disk('public')->assertExists($oldPath);
        $this->assertTrue(
            PaymentProofVersion::query()
                ->where('payment_submission_id', $submission->id)
                ->where('proof_path', $oldPath)
                ->exists()
        );
    }

    public function test_officer_can_reject_payment(): void
    {
        Mail::fake();
        $application = $this->seedAwaitingPaymentVerification();
        $submission = $application->invoice->paymentSubmission;

        Livewire::test(PaymentVerificationShow::class, ['submission' => $submission->id])
            ->call('openVerify', 'reject')
            ->set('notes', 'Bukti transfer bukan milik permohonan ini.')
            ->call('prepareConfirm')
            ->call('submit')
            ->assertHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::Rejected, $application->status);
        $this->assertSame(InvoiceStatus::Cancelled, $application->invoice->status);
        $this->assertSame(PaymentSubmissionStatus::Rejected, $application->invoice->paymentSubmission->status);
    }
}
