<?php

namespace Tests\Feature\Tariff;

use App\Livewire\Payments\Show as PaymentShow;
use App\Livewire\Tariff\Index;
use App\Livewire\Tariff\Show;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\Master\BankAccount;
use App\Models\Master\Service;
use App\Models\Master\Tariff;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\InvoiceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TariffDeterminationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{application: Application, tariff: Tariff, bank: BankAccount}
     */
    protected function seedAwaitingTariff(): array
    {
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
            'bank_name' => 'Bank Sulselbar',
            'account_number' => '1234567890',
            'account_holder' => 'RSUD Daya',
        ]);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'status' => ApplicationStatus::AwaitingTariff,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0200',
            'submitted_at' => now()->subDays(2),
            'verification_completed_at' => now()->subDay(),
            'title' => 'Penelitian Tarif',
        ]);

        return compact('application', 'tariff', 'bank');
    }

    public function test_tariff_index_renders(): void
    {
        $this->seedAwaitingTariff();

        $this->get(route('tariff.awaiting'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Penelitian Tarif');
    }

    public function test_officer_can_determine_tariff_and_create_invoice(): void
    {
        Mail::fake();

        ['application' => $application, 'tariff' => $tariff, 'bank' => $bank] = $this->seedAwaitingTariff();

        Livewire::test(Show::class, ['application' => $application->id])
            ->set('tariff_id', $tariff->id)
            ->set('bank_account_id', $bank->id)
            ->set('base_amount', '250000')
            ->set('final_base_amount', '250000')
            ->set('additional_fees', [
                ['name' => 'Biaya administrasi tambahan', 'amount' => '50000'],
            ])
            ->set('payment_notes', 'Transfer sebelum jatuh tempo.')
            ->call('prepareConfirm')
            ->assertHasNoErrors()
            ->call('submit')
            ->assertHasNoErrors();

        $application->refresh();

        $this->assertSame(ApplicationStatus::AwaitingPayment, $application->status);
        $this->assertNotNull($application->invoice);
        $this->assertSame(InvoiceStatus::Unpaid, $application->invoice->status);
        $this->assertEquals(300000, (float) $application->invoice->total_amount);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'invoice_created',
        ]);
    }

    public function test_adjustment_requires_reason(): void
    {
        ['application' => $application, 'tariff' => $tariff, 'bank' => $bank] = $this->seedAwaitingTariff();

        Livewire::test(Show::class, ['application' => $application->id])
            ->set('tariff_id', $tariff->id)
            ->set('bank_account_id', $bank->id)
            ->set('base_amount', '250000')
            ->set('final_base_amount', '200000')
            ->set('adjustment_reason', '')
            ->call('prepareConfirm')
            ->assertHasErrors(['adjustment_reason']);
    }

    public function test_applicant_portal_invoice_page_renders(): void
    {
        Mail::fake();

        ['application' => $application, 'tariff' => $tariff, 'bank' => $bank] = $this->seedAwaitingTariff();

        Livewire::test(Show::class, ['application' => $application->id])
            ->set('tariff_id', $tariff->id)
            ->set('bank_account_id', $bank->id)
            ->set('base_amount', '250000')
            ->set('final_base_amount', '250000')
            ->call('prepareConfirm')
            ->call('submit');

        $invoice = $application->fresh()->invoice;

        $this->get(route('applicant-portal.invoice', [
            'applicant' => $application->applicant_id,
            'invoice' => $invoice->id,
        ]))
            ->assertRedirect(route('payments.show', $invoice));

        $this->get(route('payments.show', $invoice))
            ->assertOk()
            ->assertSeeLivewire(PaymentShow::class)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Bukti Pembayaran');
    }
}
