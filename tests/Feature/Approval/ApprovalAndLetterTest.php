<?php

namespace Tests\Feature\Approval;

use App\Livewire\Approvals\Show as ApprovalShow;
use App\Livewire\Letters\Verify;
use App\Livewire\PaymentVerification\Show as PaymentVerificationShow;
use App\Livewire\Payments\Show as PaymentShow;
use App\Livewire\Tariff\Show as TariffShow;
use App\Mail\TemplatedApplicationMail;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\IssuedLetter;
use App\Models\Master\BankAccount;
use App\Models\Master\EmailTemplate;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Service;
use App\Models\Master\Signatory;
use App\Models\Master\Tariff;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\IssuedLetterStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ApprovalAndLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function seedTemplates(): void
    {
        foreach ([
            'APP_INVOICE_ISSUED',
            'APP_PAYMENT_SUBMITTED',
            'APP_PAYMENT_APPROVED',
            'APP_LETTER_ISSUED',
            'APP_APPROVAL_REJECTED',
            'APP_APPROVAL_RETURNED',
        ] as $code) {
            EmailTemplate::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $code,
                    'subject' => $code.' {{nomor_pengajuan}} {{nomor_surat}}',
                    'body' => '<p>{{nama_pemohon}} {{catatan_penolakan}} {{catatan_pengembalian}}</p>',
                    'is_active' => true,
                ],
            );
        }
    }

    protected function seedAwaitingApproval(): Application
    {
        Mail::fake();
        Storage::fake('public');
        $this->seedTemplates();

        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create(['code' => 'PEN']);
        LetterTemplate::factory()->create([
            'service_id' => $service->id,
            'name' => 'Surat Izin Penelitian',
            'body' => '<p>Izin kepada {{nama_pemohon}} untuk {{judul_penelitian}}.</p>',
            'is_active' => true,
        ]);
        Signatory::factory()->create([
            'name' => 'Dr. Penandatangan',
            'position' => 'Direktur',
            'nip' => '197001011990031001',
            'is_active' => true,
            'valid_from' => now()->subYear()->toDateString(),
            'valid_until' => now()->addYear()->toDateString(),
            'signature_path' => null,
        ]);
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
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0500',
            'submitted_at' => now()->subDays(3),
            'verification_completed_at' => now()->subDays(2),
            'title' => 'Penelitian Persetujuan Surat',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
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
            ->set('sender_account_name', 'Budi')
            ->set('transfer_amount', '250000')
            ->set('proof', UploadedFile::fake()->image('bukti.jpg'))
            ->call('submit');

        $submission = $application->fresh()->paymentSubmission;

        Livewire::test(PaymentVerificationShow::class, ['submission' => $submission->id])
            ->call('openVerify', 'approve')
            ->set('notes', 'OK')
            ->call('prepareConfirm')
            ->call('submit');

        return $application->fresh(['invoice', 'paymentSubmission', 'applicant', 'service']);
    }

    public function test_officer_can_approve_and_issue_letter(): void
    {
        Mail::fake();
        Storage::fake('public');

        $application = $this->seedAwaitingApproval();
        $this->assertSame(ApplicationStatus::AwaitingApproval, $application->status);

        Livewire::test(ApprovalShow::class, ['application' => $application->id])
            ->call('openDecide', 'approve')
            ->call('prepareConfirm')
            ->assertHasNoErrors()
            ->call('submit')
            ->assertHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::AwaitingCompletionConfirmation, $application->status);
        $this->assertNotNull($application->issuedLetter);
        $this->assertSame(IssuedLetterStatus::Valid, $application->issuedLetter->status);
        Storage::disk('public')->assertExists($application->issuedLetter->pdf_path);
        Storage::disk('public')->assertExists($application->issuedLetter->qr_path);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'letter_issued',
        ]);
        Mail::assertQueued(TemplatedApplicationMail::class);
    }

    public function test_public_letter_verification_page(): void
    {
        Mail::fake();
        Storage::fake('public');

        $application = $this->seedAwaitingApproval();

        Livewire::test(ApprovalShow::class, ['application' => $application->id])
            ->call('openDecide', 'approve')
            ->call('prepareConfirm')
            ->call('submit');

        $letter = IssuedLetter::query()->firstOrFail();

        $this->get(route('letters.verify', $letter->verification_uuid))
            ->assertOk()
            ->assertSeeLivewire(Verify::class)
            ->assertSee('Valid')
            ->assertSee($letter->letter_number)
            ->assertSee($application->applicant->full_name);
    }

    public function test_reject_requires_notes(): void
    {
        $application = $this->seedAwaitingApproval();

        Livewire::test(ApprovalShow::class, ['application' => $application->id])
            ->call('openDecide', 'reject')
            ->set('notes', '')
            ->call('prepareConfirm')
            ->assertHasErrors(['notes']);
    }

    public function test_return_to_payment_verification(): void
    {
        Mail::fake();
        $application = $this->seedAwaitingApproval();

        Livewire::test(ApprovalShow::class, ['application' => $application->id])
            ->call('openDecide', 'return_payment')
            ->set('notes', 'Perlu cek ulang bukti transfer.')
            ->call('prepareConfirm')
            ->call('submit')
            ->assertHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::AwaitingPaymentVerification, $application->status);
        $this->assertSame('awaiting_verification', $application->paymentSubmission->status->value);
    }
}
