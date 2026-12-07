<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPembayaranData;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangPortalAccountData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\DTOs\Magang\MagangTariffDeterminationData;
use App\Livewire\Magang\Pembayaran\Index as PembayaranIndex;
use App\Livewire\Magang\Portal\Invoice as PortalInvoice;
use App\Livewire\Magang\SuratMasuk\Show as SuratMasukShow;
use App\Livewire\Magang\Tagihan\Show as TagihanShow;
use App\Livewire\Magang\Tarif\Form as TarifForm;
use App\Livewire\Magang\Tarif\Index as TarifIndex;
use App\Livewire\MasterData\Tariffs\Index as MasterTariffIndex;
use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangPembayaran;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Magang\MagangTagihan;
use App\Models\Master\BankAccount;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\Master\Tariff;
use App\Models\User;
use App\Services\Magang\MagangPaymentService;
use App\Services\Magang\MagangPortalAccountService;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Magang\MagangTariffService;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPembayaranStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use App\Support\Enums\TariffCategory;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class MagangPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected Campus $campus;

    protected StudyProgram $program;

    protected EducationLevel $level;

    protected BankAccount $bank;

    protected Tariff $tariff;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->campus = Campus::factory()->create(['name' => 'Universitas Hasanuddin', 'is_active' => true]);
        $this->program = StudyProgram::factory()->create(['campus_id' => $this->campus->id, 'name' => 'Keperawatan', 'is_active' => true]);
        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->bank = BankAccount::factory()->create([
            'is_active' => true,
            'is_default' => true,
            'bank_name' => 'Bank Sulselbar',
            'account_number' => '1234567890',
            'account_holder' => 'RSUD Daya',
        ]);
        $this->tariff = $this->internshipTariff('MAG-01', 'Magang Keperawatan', 750000);
    }

    public function test_seeder_creates_permissions_portal_role_and_email_templates(): void
    {
        foreach (['MAGANG_TARIFF_DETERMINED', 'MAGANG_INVOICE_ISSUED', 'MAGANG_PAYMENT_RECEIVED', 'MAGANG_PAYMENT_REVISION_REQUIRED', 'MAGANG_PAYMENT_REJECTED', 'MAGANG_PAYMENT_APPROVED'] as $code) {
            $this->assertTrue(EmailTemplate::query()->where('code', $code)->where('is_active', true)->exists(), $code);
        }

        $keuangan = $this->userWithRole('Petugas Keuangan');
        $this->assertTrue($keuangan->hasEffectivePermission('magang_tariff.create'));
        $this->assertFalse($keuangan->hasEffectivePermission('magang_tariff.override'));

        $verifikator = $this->userWithRole('Verifikator Pembayaran');
        $this->assertTrue($verifikator->hasEffectivePermission('magang_payment.verify'));

        $portal = $this->userWithRole(User::MAGANG_PORTAL_ROLE);
        $this->assertTrue($portal->hasEffectivePermission('magang_portal.pay'));
        $this->assertFalse($portal->hasEffectivePermission('magang.view'));

        $this->seed(MagangSeeder::class);
        $this->assertSame(1, EmailTemplate::query()->where('code', 'MAGANG_INVOICE_ISSUED')->count());
    }

    public function test_master_tariff_supports_internship_category_without_service(): void
    {
        Livewire::test(MasterTariffIndex::class)
            ->call('openCreate')
            ->set('category', TariffCategory::Internship->value)
            ->set('amount', '500000')
            ->set('effective_date', now()->toDateString())
            ->call('save')
            ->assertHasErrors(['code', 'name'])
            ->set('code', 'MAG-02')
            ->set('name', 'Magang Farmasi')
            ->set('bank_account_id', $this->bank->id)
            ->set('end_date', now()->subDay()->toDateString())
            ->call('save')
            ->assertHasErrors(['end_date'])
            ->set('end_date', now()->addYear()->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $tariff = Tariff::query()->where('code', 'MAG-02')->firstOrFail();
        $this->assertNull($tariff->service_id);
        $this->assertSame(TariffCategory::Internship, $tariff->category);
        $this->assertSame($this->bank->id, $tariff->bank_account_id);

        Livewire::test(MasterTariffIndex::class)
            ->call('openCreate')
            ->set('category', TariffCategory::Application->value)
            ->set('amount', '250000')
            ->set('effective_date', now()->toDateString())
            ->call('save')
            ->assertHasErrors(['service_id']);

        $this->get(route('master-data.tariffs', ['kategori' => 'internship']))
            ->assertOk()
            ->assertSee('Magang Farmasi');
    }

    public function test_only_active_and_effective_internship_tariffs_are_available(): void
    {
        $this->internshipTariff('MAG-OLD', 'Tarif Kedaluwarsa', 100000, ['end_date' => now()->subDay()->toDateString(), 'effective_date' => now()->subYear()->toDateString()]);
        $this->internshipTariff('MAG-OFF', 'Tarif Nonaktif', 100000, ['is_active' => false]);
        $this->internshipTariff('MAG-NEXT', 'Tarif Mendatang', 100000, ['effective_date' => now()->addMonth()->toDateString()]);
        $service = Service::factory()->create();
        Tariff::factory()->create(['service_id' => $service->id, 'is_active' => true, 'effective_date' => now()->subDay()->toDateString()]);

        $available = app(MagangTariffService::class)->availableTariffs();

        $this->assertSame([$this->tariff->id], $available->pluck('id')->all());
    }

    public function test_determine_tariff_issues_invoice_with_immutable_snapshot(): void
    {
        $peserta = $this->verifiedPeserta('Ahmad');

        Livewire::test(TarifIndex::class)
            ->assertSee('Ahmad')
            ->call('setTariffStatus', 'determined')
            ->assertDontSee('Ahmad');

        Livewire::test(TarifForm::class, ['peserta' => $peserta->id])
            ->assertSet('tariff_id', $this->tariff->id)
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSet('showConfirm', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $tagihan = MagangTagihan::query()->where('peserta_id', $peserta->id)->firstOrFail();
        $this->assertSame('INV-MAG-'.now()->year.'-000001', $tagihan->invoice_number);
        $this->assertSame(MagangTagihanStatus::Unpaid, $tagihan->status);
        $this->assertEquals(750000, (float) $tagihan->amount);
        $this->assertEquals(750000, (float) $tagihan->master_amount);
        $this->assertFalse($tagihan->amount_overridden);
        $this->assertSame('MAG-01', $tagihan->tariff_code);
        $this->assertSame('Bank Sulselbar', $tagihan->bank_name);
        $this->assertSame('1234567890', $tagihan->account_number);
        $this->assertNotNull($tagihan->due_date);

        $events = $peserta->histories()->where('tagihan_id', $tagihan->id)->pluck('event')->map->value->all();
        $this->assertEqualsCanonicalizing([MagangHistoryEvent::TariffDetermined->value, MagangHistoryEvent::InvoiceIssued->value], $events);

        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => $mail->hasTo('ahmad@example.com')
            && str_contains($mail->emailSubject, $tagihan->invoice_number)
            && str_contains($mail->emailBody, '1234567890'));
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Tarif Magang Ditetapkan'));

        $this->tariff->update(['amount' => 999000, 'name' => 'Diubah']);
        $this->bank->update(['account_number' => '0000000000']);
        $tagihan->refresh();
        $this->assertEquals(750000, (float) $tagihan->amount, 'Snapshot tidak berubah saat master diubah.');
        $this->assertSame('Magang Keperawatan', $tagihan->tariff_name);
        $this->assertSame('1234567890', $tagihan->account_number);

        $this->expectException(ValidationException::class);
        app(MagangTariffService::class)->determine($peserta->id, MagangTariffDeterminationData::fromArray(['tariff_id' => $this->tariff->id]));
    }

    public function test_tariff_requires_verified_participant(): void
    {
        $peserta = $this->verifiedPeserta('Ahmad');
        $peserta->update(['status' => MagangPesertaStatus::AwaitingVerification->value]);

        $this->expectException(ValidationException::class);
        app(MagangTariffService::class)->determine($peserta->id, MagangTariffDeterminationData::fromArray(['tariff_id' => $this->tariff->id]));
    }

    public function test_override_requires_special_permission_and_reason(): void
    {
        $peserta = $this->verifiedPeserta('Ahmad');

        $this->actingAs($this->userWithRole('Petugas Keuangan'));

        Livewire::test(TarifForm::class, ['peserta' => $peserta->id])
            ->set('override', true)
            ->set('amount', '500000')
            ->set('override_reason', 'Kerja sama kampus.')
            ->call('save')
            ->assertForbidden();

        $this->assertSame(0, MagangTagihan::query()->count());

        $admin = $this->userWithRole('Admin Diklat');
        $this->actingAs($admin);

        Livewire::test(TarifForm::class, ['peserta' => $peserta->id])
            ->set('override', true)
            ->set('amount', '500000')
            ->call('save')
            ->assertHasErrors(['override_reason'])
            ->set('override_reason', 'Kerja sama kampus.')
            ->call('save')
            ->assertHasNoErrors();

        $tagihan = MagangTagihan::query()->firstOrFail();
        $this->assertTrue($tagihan->amount_overridden);
        $this->assertEquals(500000, (float) $tagihan->amount);
        $this->assertEquals(750000, (float) $tagihan->master_amount);
        $this->assertSame('Kerja sama kampus.', $tagihan->override_reason);
        $this->assertSame($admin->id, $tagihan->overridden_by);
        $this->assertNotNull($tagihan->overridden_at);
    }

    public function test_cancel_and_reissue_invoice_before_payment(): void
    {
        $peserta = $this->verifiedPeserta('Ahmad');
        $old = $this->determine($peserta);

        Livewire::test(TagihanShow::class, ['tagihan' => $old->id])
            ->call('openCancel')
            ->call('submitCancel')
            ->assertHasErrors(['reason'])
            ->set('cancelReason', 'Salah kategori tarif.')
            ->call('submitCancel')
            ->assertHasNoErrors()
            ->assertRedirect(route('magang.tarif.create', $peserta->id));

        $old->refresh();
        $this->assertSame(MagangTagihanStatus::Cancelled, $old->status);
        $this->assertSame('Salah kategori tarif.', $old->cancel_reason);
        $this->assertNotNull($old->cancelled_at);

        $new = $this->determine($peserta);
        $this->assertSame('INV-MAG-'.now()->year.'-000002', $new->invoice_number);
        $this->assertSame($new->id, $peserta->fresh()->tagihanAktif->id);
        $this->assertSame(2, $peserta->tagihan()->count());
    }

    public function test_full_payment_flow_with_versioning_revision_rejection_and_approval(): void
    {
        $peserta = $this->verifiedPeserta('Ahmad');
        $tagihan = $this->determine($peserta);
        $portal = $this->linkPortal($peserta->suratMasuk);
        $staff = auth()->user();

        $this->actingAs($portal);
        $this->uploadProof($tagihan, 700000)
            ->assertSee('Nominal transfer lebih kecil dari tagihan');

        $tagihan->refresh();
        $this->assertSame(MagangTagihanStatus::AwaitingVerification, $tagihan->status);
        $v1 = MagangPembayaran::query()->where('tagihan_id', $tagihan->id)->where('version', 1)->firstOrFail();
        $this->assertSame(MagangPembayaranStatus::Pending, $v1->status);
        Storage::disk('local')->assertExists($v1->file_path);
        $this->assertSame($portal->id, $v1->submitted_by);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Diterima'));

        Livewire::test(PortalInvoice::class, ['tagihan' => $tagihan->id])
            ->call('openUpload')
            ->assertForbidden();

        $this->get(route('magang.pembayaran.bukti', $v1))->assertOk();

        $this->actingAs($staff);
        $show = Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->assertSee('KURANG BAYAR')
            ->call('openDecision', MagangPembayaranStatus::RevisionRequired->value)
            ->call('submitDecision')
            ->assertHasErrors(['notes'])
            ->set('decisionNotes', 'Nominal kurang Rp50.000.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame(MagangTagihanStatus::RevisionRequired, $tagihan->fresh()->status);
        $this->assertSame(MagangPembayaranStatus::RevisionRequired, $v1->fresh()->status);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Perbaikan Bukti Pembayaran')
            && str_contains($mail->emailBody, 'Nominal kurang Rp50.000.'));

        $this->actingAs($portal);
        $this->uploadProof($tagihan, 750000)->assertSee('Sesuai');
        $this->assertSame(MagangTagihanStatus::AwaitingVerification, $tagihan->fresh()->status);

        $this->actingAs($staff);
        Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->call('openDecision', MagangPembayaranStatus::Rejected->value)
            ->set('decisionNotes', 'Bukti transfer tidak terbaca.')
            ->call('submitDecision')
            ->assertHasNoErrors();
        $this->assertSame(MagangTagihanStatus::Rejected, $tagihan->fresh()->status);

        $this->actingAs($portal);
        $this->uploadProof($tagihan, 750000);

        $this->actingAs($staff);
        Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->assertSee('SESUAI')
            ->call('openDecision', MagangPembayaranStatus::Approved->value)
            ->call('submitDecision')
            ->assertHasNoErrors()
            ->assertSee('SIAP DIJADWALKAN ORIENTASI')
            ->assertSee('Jadwalkan Orientasi');

        $tagihan->refresh();
        $this->assertSame(MagangTagihanStatus::Paid, $tagihan->status);
        $this->assertEquals(750000, (float) $tagihan->paid_amount);
        $this->assertNotNull($tagihan->paid_at);
        $this->assertSame($staff->id, $tagihan->verified_by);

        $versions = MagangPembayaran::query()->where('tagihan_id', $tagihan->id)->orderBy('version')->get();
        $this->assertSame([1, 2, 3], $versions->pluck('version')->all());
        $this->assertSame(
            [MagangPembayaranStatus::RevisionRequired, MagangPembayaranStatus::Rejected, MagangPembayaranStatus::Approved],
            $versions->pluck('status')->all(),
        );
        foreach ($versions as $version) {
            Storage::disk('local')->assertExists($version->file_path);
        }

        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Lunas'));

        $summary = $peserta->fresh()->load('tagihanAktif')->progressSummary();
        $this->assertTrue($summary['next']['ready']);
        $this->assertTrue($peserta->fresh()->isReadyForOrientation());

        $paymentEvents = $peserta->histories()->whereIn('event', MagangHistoryEvent::paymentEvents())->count();
        $this->assertGreaterThanOrEqual(8, $paymentEvents);

        // LUNAS bersifat final, termasuk bagi Super Admin yang melewati policy.
        $show->call('openDecision', MagangPembayaranStatus::Rejected->value)->assertSet('showDecision', false);
        Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->call('openCancel')
            ->assertSet('showCancel', false);

        $this->actingAs($this->userWithRole('Verifikator Pembayaran'));
        Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->call('openDecision', MagangPembayaranStatus::Rejected->value)
            ->assertForbidden();

        try {
            app(MagangPaymentService::class)->verify($tagihan->id, MagangPembayaranStatus::Rejected, 'x');
            $this->fail('Tagihan lunas tidak boleh diverifikasi ulang.');
        } catch (ValidationException) {
        }

        try {
            app(MagangTariffService::class)->cancel($tagihan->id, 'x');
            $this->fail('Tagihan lunas tidak boleh dibatalkan.');
        } catch (ValidationException) {
        }

        $this->actingAs($portal);
        Livewire::test(PortalInvoice::class, ['tagihan' => $tagihan->id])
            ->assertSee('LUNAS')
            ->call('openUpload')
            ->assertForbidden();
    }

    public function test_upload_validates_file_type_and_fields(): void
    {
        $peserta = $this->verifiedPeserta('Ahmad');
        $tagihan = $this->determine($peserta);
        $this->actingAs($this->linkPortal($peserta->suratMasuk));

        Livewire::test(PortalInvoice::class, ['tagihan' => $tagihan->id])
            ->call('openUpload')
            ->set('file', UploadedFile::fake()->create('bukti.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))
            ->set('sender_bank', '')
            ->set('transfer_date', now()->addDay()->toDateString())
            ->call('submit')
            ->assertHasErrors(['file', 'sender_bank', 'sender_name', 'transfer_date']);

        $this->assertSame(0, MagangPembayaran::query()->count());
        $this->assertSame(MagangTagihanStatus::Unpaid, $tagihan->fresh()->status);
    }

    public function test_payment_verification_index_filters(): void
    {
        $ahmad = $this->verifiedPeserta('Ahmad');
        $budi = $this->verifiedPeserta('Budi');
        $ahmadInvoice = $this->determine($ahmad);
        $budiInvoice = $this->determine($budi, override: 1500000);

        $payments = app(MagangPaymentService::class);
        foreach ([[$ahmadInvoice, 750000], [$budiInvoice, 1500000]] as [$invoice, $amount]) {
            $payments->submit($invoice->id, MagangPembayaranData::fromArray([
                'transfer_date' => now()->toDateString(),
                'sender_bank' => 'BRI',
                'sender_name' => 'Pengirim',
                'transfer_amount' => $amount,
            ]), UploadedFile::fake()->image('bukti.jpg'));
        }

        $this->get(route('magang.pembayaran.index'))->assertOk()->assertSee($ahmadInvoice->invoice_number);

        Livewire::test(PembayaranIndex::class)
            ->assertSee($ahmadInvoice->invoice_number)
            ->assertSee($budiInvoice->invoice_number)
            ->set('amount_min', '1000000')
            ->assertDontSee($ahmadInvoice->invoice_number)
            ->assertSee($budiInvoice->invoice_number)
            ->set('amount_min', '')
            ->set('search', 'Ahmad')
            ->assertSee($ahmadInvoice->invoice_number)
            ->assertDontSee($budiInvoice->invoice_number)
            ->set('search', '')
            ->set('date_from', now()->addDay()->toDateString())
            ->assertDontSee($ahmadInvoice->invoice_number);
    }

    public function test_portal_account_per_permohonan_lists_participants_and_positions(): void
    {
        $surat = $this->registerMany(['Ahmad', 'Budi']);
        [$ahmad, $budi] = $surat->peserta->sortBy('full_name')->values()->all();
        $ahmad->update(['status' => MagangPesertaStatus::Verified->value, 'verified_at' => now()]);
        $this->determine($ahmad);

        Livewire::test(SuratMasukShow::class, ['suratMasuk' => $surat->id])
            ->call('openPortalForm')
            ->set('portalName', 'Admin Prodi Keperawatan')
            ->set('portalEmail', 'bad-email')
            ->call('savePortalAccount')
            ->assertHasErrors(['email'])
            ->set('portalEmail', 'prodi@unhas.ac.id')
            ->call('savePortalAccount')
            ->assertHasNoErrors()
            ->assertSee('prodi@unhas.ac.id');

        $portal = User::query()->where('email', 'prodi@unhas.ac.id')->firstOrFail();
        $this->assertTrue($portal->isMagangPortalUser());
        $this->assertSame($portal->id, $surat->fresh()->portal_user_id);

        $this->actingAs($portal);

        $this->get(route('dashboard'))->assertRedirect(route('magang.portal.index'));
        $this->get(route('magang.portal.index'))->assertRedirect(route('magang.portal.show', $surat->id));
        $this->get(route('magang.portal.show', $surat))
            ->assertOk()
            ->assertSee('Ahmad')
            ->assertSee('Budi')
            ->assertSee('Menunggu pembayaran')
            ->assertSee($ahmad->tagihanAktif()->first()->invoice_number);

        $this->expectException(ValidationException::class);
        app(MagangPortalAccountService::class)->link($surat->id, MagangPortalAccountData::fromArray(['name' => 'X', 'email' => 'x@example.com']));
    }

    public function test_portal_email_cannot_take_over_staff_account(): void
    {
        $surat = $this->registerMany(['Ahmad']);
        $staff = $this->userWithRole('Admin Diklat');

        $this->expectException(ValidationException::class);
        app(MagangPortalAccountService::class)->link($surat->id, MagangPortalAccountData::fromArray(['name' => 'X', 'email' => $staff->email]));
    }

    public function test_owner_only_access_and_role_restrictions(): void
    {
        $ahmad = $this->verifiedPeserta('Ahmad');
        $tagihan = $this->determine($ahmad);
        $owner = $this->linkPortal($ahmad->suratMasuk);

        $otherSurat = $this->registerMany(['Citra']);
        $stranger = $this->linkPortal($otherSurat, 'lain@kampus.ac.id');

        $this->actingAs($owner);
        $this->uploadProof($tagihan, 750000);
        $proof = MagangPembayaran::query()->firstOrFail();

        $this->get(route('magang.portal.invoice', $tagihan))->assertOk();
        $this->get(route('magang.tarif.index'))->assertForbidden();
        $this->get(route('magang.pembayaran.index'))->assertForbidden();
        $this->get(route('magang.tagihan.show', $tagihan))->assertForbidden();
        $this->get(route('magang.peserta.index'))->assertForbidden();

        $this->actingAs($stranger);
        $this->get(route('magang.portal.invoice', $tagihan))->assertForbidden();
        $this->get(route('magang.portal.show', $ahmad->suratMasuk))->assertForbidden();
        $this->get(route('magang.pembayaran.bukti', $proof))->assertForbidden();
        $this->get(route('magang.portal.show', $otherSurat))->assertOk()->assertDontSee('Ahmad');

        $pemohon = $this->userWithRole('Pemohon');
        $this->actingAs($pemohon);
        $this->get(route('magang.portal.index'))->assertForbidden();
        $this->get(route('magang.tarif.index'))->assertForbidden();
        $this->get(route('magang.portal.invoice', $tagihan))->assertForbidden();

        $direktur = $this->userWithRole('Direktur');
        $this->actingAs($direktur);
        $this->get(route('magang.tarif.index'))->assertOk();
        $this->get(route('magang.tagihan.show', $tagihan))->assertOk()->assertDontSee('Setujui Pembayaran');
        $this->get(route('magang.tarif.create', $ahmad))->assertForbidden();
        Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->call('openDecision', MagangPembayaranStatus::Approved->value)
            ->assertForbidden();

        $verifikator = $this->userWithRole('Verifikator Pembayaran');
        $this->actingAs($verifikator);
        Livewire::test(TagihanShow::class, ['tagihan' => $tagihan->id])
            ->call('openDecision', MagangPembayaranStatus::Approved->value)
            ->call('submitDecision')
            ->assertHasNoErrors();
        $this->assertSame(MagangTagihanStatus::Paid, $tagihan->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function internshipTariff(string $code, string $name, int $amount, array $attributes = []): Tariff
    {
        return Tariff::query()->create(array_merge([
            'category' => TariffCategory::Internship->value,
            'service_id' => null,
            'code' => $code,
            'name' => $name,
            'amount' => $amount,
            'bank_account_id' => $this->bank->id,
            'effective_date' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ], $attributes));
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->syncRoles([$role]);

        return $user;
    }

    protected function determine(MagangPeserta $peserta, ?int $override = null): MagangTagihan
    {
        return app(MagangTariffService::class)->determine($peserta->id, MagangTariffDeterminationData::fromArray(array_filter([
            'tariff_id' => $this->tariff->id,
            'override' => $override !== null,
            'amount' => $override,
            'override_reason' => $override !== null ? 'Penyesuaian kerja sama.' : null,
        ], fn ($value) => $value !== null)));
    }

    protected function linkPortal(MagangSuratMasuk $surat, string $email = 'prodi@unhas.ac.id'): User
    {
        app(MagangPortalAccountService::class)->link($surat->id, MagangPortalAccountData::fromArray([
            'name' => 'Admin Prodi',
            'email' => $email,
        ]));

        return $surat->fresh()->portalUser;
    }

    protected function uploadProof(MagangTagihan $tagihan, int $amount): Testable
    {
        return Livewire::test(PortalInvoice::class, ['tagihan' => $tagihan->id])
            ->call('openUpload')
            ->set('file', UploadedFile::fake()->create('bukti.pdf', 80, 'application/pdf'))
            ->set('sender_bank', 'BNI')
            ->set('sender_name', 'Universitas Hasanuddin')
            ->set('transfer_amount', (string) $amount)
            ->call('submit')
            ->assertHasNoErrors();
    }

    protected function verifiedPeserta(string $name): MagangPeserta
    {
        $peserta = $this->registerMany([$name])->peserta->first();
        $peserta->update(['status' => MagangPesertaStatus::Verified->value, 'verified_at' => now()]);

        return $peserta->fresh(['suratMasuk']);
    }

    /**
     * @param  list<string>  $names
     */
    protected function registerMany(array $names): MagangSuratMasuk
    {
        $pengantar = ServiceRequirement::query()->internship()->where('code', 'SURAT_PENGANTAR_KAMPUS')->firstOrFail();

        $participants = array_map(fn (string $name) => [
            'data' => MagangPesertaData::fromArray([
                'full_name' => $name,
                'nim' => 'C0512210'.strlen($name).random_int(100, 999),
                'gender' => 'male',
                'email' => strtolower($name).'@example.com',
                'education_level_id' => $this->level->id,
                'study_program_id' => $this->program->id,
            ]),
            'documents' => [
                $pengantar->id => UploadedFile::fake()->create('pengantar.pdf', 50, 'application/pdf'),
            ],
        ], $names);

        $surat = app(MagangSuratMasukService::class)->save(
            null,
            MagangSuratMasukData::fromArray([
                'letter_number' => random_int(100, 999).'/UNHAS/IX/2026',
                'letter_date' => now()->subDays(3)->toDateString(),
                'received_date' => now()->subDay()->toDateString(),
                'campus_id' => $this->campus->id,
                'subject' => 'Permohonan Praktik Kerja Lapangan',
            ]),
            UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            $participants,
        );

        return $surat->load('peserta');
    }
}
