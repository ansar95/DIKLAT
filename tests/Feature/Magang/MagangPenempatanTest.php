<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPenempatanData;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\DTOs\Magang\MagangTariffDeterminationData;
use App\Livewire\Magang\Penempatan\Index as PenempatanIndex;
use App\Livewire\Magang\Penempatan\Show as PenempatanShow;
use App\Livewire\Magang\Peserta\Show as PesertaShow;
use App\Livewire\MasterData\ClinicalInstructors\Index as ClinicalInstructorsIndex;
use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPenempatanHistory;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\BankAccount;
use App\Models\Master\Campus;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\HospitalUnit;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\Master\Tariff;
use App\Models\User;
use App\Services\Magang\MagangPenempatanService;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Magang\MagangTariffService;
use App\Support\Enums\MagangPenempatanEvent;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use App\Support\Enums\TariffCategory;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MagangPenempatanTest extends TestCase
{
    use RefreshDatabase;

    protected EducationLevel $level;

    protected Tariff $tariff;

    protected HospitalUnit $roomA;

    protected HospitalUnit $roomB;

    protected ClinicalInstructor $ciA;

    protected ClinicalInstructor $ciB;

    protected MagangPenempatanService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $bank = BankAccount::factory()->create(['is_active' => true, 'is_default' => true]);
        $this->tariff = Tariff::query()->create([
            'category' => TariffCategory::Internship->value,
            'service_id' => null,
            'code' => 'MAG-01',
            'name' => 'Magang Keperawatan',
            'amount' => 750000,
            'bank_account_id' => $bank->id,
            'effective_date' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $this->roomA = HospitalUnit::factory()->create(['name' => 'Ruang Mawar', 'is_active' => true]);
        $this->roomB = HospitalUnit::factory()->create(['name' => 'Ruang Melati', 'is_active' => true]);
        $this->ciA = ClinicalInstructor::query()->create(['name' => 'Ns. Andi', 'hospital_unit_id' => $this->roomA->id, 'is_active' => true]);
        $this->ciB = ClinicalInstructor::query()->create(['name' => 'Ns. Budi', 'hospital_unit_id' => $this->roomB->id, 'is_active' => true]);

        $this->service = app(MagangPenempatanService::class);
    }

    public function test_seeder_creates_permissions_and_email_templates(): void
    {
        foreach (['MAGANG_PLACEMENT_ASSIGNED', 'MAGANG_PLACEMENT_UPDATED', 'MAGANG_PLACEMENT_CANCELLED'] as $code) {
            $this->assertTrue(EmailTemplate::query()->where('code', $code)->where('is_active', true)->exists(), $code);
        }

        $admin = $this->userWithRole('Admin Diklat');
        foreach (['view', 'create', 'edit', 'cancel', 'bulk_assign'] as $ability) {
            $this->assertTrue($admin->hasEffectivePermission('magang_placement.'.$ability), $ability);
        }

        $direktur = $this->userWithRole('Direktur');
        $this->assertTrue($direktur->hasEffectivePermission('magang_placement.view'));
        $this->assertFalse($direktur->hasEffectivePermission('magang_placement.create'));
    }

    public function test_eligibility_reasons_are_clear(): void
    {
        $unpaid = $this->verifiedPeserta('Ani');
        $this->determine($unpaid);
        $this->assertSame('Peserta belum dapat ditempatkan karena pembayaran belum lunas.', $this->service->eligibilityReason($unpaid->fresh()));

        $paid = $this->paidPeserta('Bayu');
        $this->assertSame('Peserta belum dapat ditempatkan karena belum menyelesaikan orientasi.', $this->service->eligibilityReason($paid));

        $paid->update(['orientation_status' => MagangPesertaOrientasiStatus::Completed->value]);
        $this->assertStringStartsWith('Masa magang peserta belum ditentukan.', $this->service->eligibilityReason($paid->fresh()));

        try {
            $this->service->create($paid->id, $this->data(0, 5));
            $this->fail('Penempatan tanpa masa magang seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringStartsWith('Masa magang peserta belum ditentukan.', $e->errors()['peserta'][0]);
        }

        $this->assertNull($this->service->eligibilityReason($this->readyPeserta('Citra')));
    }

    public function test_create_validates_range_overlap_and_warns_about_gaps(): void
    {
        $peserta = $this->readyPeserta('Dewi');

        $this->expectPeriodError($peserta, $this->data(-20, -15), 'Periode penempatan harus berada dalam masa magang peserta');

        $first = $this->service->create($peserta->id, $this->data(1, 10, ['notes' => 'Membawa APD.']));
        $this->assertSame(1, $first->period_number);
        $this->assertSame(MagangPenempatanStatus::Scheduled, $first->effectiveStatus());

        // Tanggal inklusif: 1–10 dan 10–20 tumpang tindih.
        $this->expectPeriodError($peserta, $this->data(10, 20), 'Periode bertabrakan dengan Periode 1');

        $check = $this->service->checkPeriod($peserta->fresh(['penempatan.ruangan', 'penempatan.ci']), $this->day(15), $this->day(20));
        $this->assertSame([], $check['errors']);
        $this->assertStringContainsString('Masih terdapat jeda periode '.MagangPenempatan::formatRange(Carbon::parse($this->day(11)), Carbon::parse($this->day(14))), $check['warnings'][0]);

        $second = $this->service->create($peserta->id, $this->data(15, 20, ['ruangan_id' => $this->roomB->id, 'ci_id' => $this->ciB->id]));
        $this->assertSame(2, $second->period_number);

        // Mengisi jeda sebelum periode 2 menomori ulang periode berdasarkan tanggal.
        $gapFill = $this->service->create($peserta->id, $this->data(11, 14));
        $this->assertSame(2, $gapFill->period_number);
        $this->assertSame(3, $second->fresh()->period_number);

        $this->assertSame(3, $this->placementMails('Penempatan Magang Anda telah ditentukan'));
        $this->assertSame(3, MagangPenempatanHistory::query()->where('peserta_id', $peserta->id)->where('event', MagangPenempatanEvent::Created->value)->count());

        $history = MagangPenempatanHistory::query()->where('penempatan_id', $first->id)->firstOrFail();
        $this->assertSame('Ruang Mawar', $history->changes['ruangan']['to']);
        $this->assertSame('Ns. Andi', $history->changes['ci']['to']);
        $this->assertSame('Membawa APD.', $history->notes);
    }

    public function test_inactive_room_and_ci_cannot_be_chosen_but_old_placement_keeps_them(): void
    {
        $peserta = $this->readyPeserta('Eka');
        $placement = $this->service->create($peserta->id, $this->data(1, 5));

        $this->roomA->update(['is_active' => false]);
        $this->ciA->update(['is_active' => false]);

        try {
            $this->service->create($peserta->id, $this->data(6, 10));
            $this->fail('Ruangan nonaktif seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ruangan_id', $e->errors());
            $this->assertArrayHasKey('ci_id', $e->errors());
        }

        $updated = $this->service->update($placement->id, $this->data(2, 6, ['change_note' => 'Penyesuaian jadwal']));
        $this->assertSame($this->roomA->id, $updated->ruangan_id);
        $this->assertSame($this->day(2), $updated->start_date->toDateString());
        $this->assertSame('Ruang Mawar', $updated->fresh('ruangan')->ruangan->name);
    }

    public function test_bulk_assign_is_all_or_nothing_and_creates_one_record_per_participant(): void
    {
        $ready = [$this->readyPeserta('Fajar'), $this->readyPeserta('Gita'), $this->readyPeserta('Hana', 'Universitas Negeri Makassar')];
        $notReady = $this->paidPeserta('Indra');
        $ids = array_map(fn (MagangPeserta $p) => $p->id, [...$ready, $notReady]);

        $preview = $this->service->previewBulk($ids, $this->data(1, 10));
        $this->assertCount(3, $preview['ok']);
        $this->assertCount(1, $preview['failed']);
        $this->assertSame('Peserta belum dapat ditempatkan karena belum menyelesaikan orientasi.', $preview['failed'][0]['reason']);

        try {
            $this->service->bulkAssign($ids, $this->data(1, 10));
            $this->fail('Bulk dengan peserta gagal seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Indra', $e->errors()['peserta_ids'][0]);
        }
        $this->assertSame(0, MagangPenempatan::query()->count());

        $created = $this->service->bulkAssign(array_slice($ids, 0, 3), $this->data(1, 10));
        $this->assertCount(3, $created);
        $this->assertSame(3, MagangPenempatan::query()->where('ci_id', $this->ciA->id)->count());
        $this->assertSame(1, MagangPenempatan::query()->distinct()->count('batch_id'));
        $this->assertSame(3, MagangPenempatanHistory::query()->where('event', MagangPenempatanEvent::BulkAssigned->value)->count());
        $this->assertSame(3, $this->placementMails('Penempatan Magang Anda telah ditentukan'));
    }

    public function test_edit_only_scheduled_and_cancel_requires_reason_keeping_history(): void
    {
        $peserta = $this->readyPeserta('Joko');
        $active = $this->service->create($peserta->id, $this->data(-3, 4));
        $scheduled = $this->service->create($peserta->id, $this->data(5, 12));
        $this->assertSame(MagangPenempatanStatus::Active, $active->effectiveStatus());

        try {
            $this->service->update($active->id, $this->data(-3, 6));
            $this->fail('Periode aktif seharusnya tidak dapat diubah.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Batalkan penempatan ini dengan alasan, lalu buat periode baru.', $e->errors()['start_date'][0]);
        }

        $this->service->update($scheduled->id, $this->data(5, 12, ['ruangan_id' => $this->roomB->id, 'ci_id' => $this->ciB->id, 'change_note' => 'Permintaan CI']));
        $history = MagangPenempatanHistory::query()->where('penempatan_id', $scheduled->id)->where('event', MagangPenempatanEvent::Updated->value)->firstOrFail();
        $this->assertSame(['from' => 'Ruang Mawar', 'to' => 'Ruang Melati'], $history->changes['ruangan']);
        $this->assertSame(['from' => 'Ns. Andi', 'to' => 'Ns. Budi'], $history->changes['ci']);
        $this->assertSame('Permintaan CI', $history->notes);

        try {
            $this->service->cancel($active->id, '   ');
            $this->fail('Pembatalan tanpa alasan seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
        }

        $cancelled = $this->service->cancel($active->id, 'Peserta dipindahkan ke ruangan lain.');
        $this->assertSame(MagangPenempatanStatus::Cancelled, $cancelled->status);
        $this->assertSame(1, $cancelled->period_number);
        $this->assertSame(1, $scheduled->fresh()->period_number);
        $this->assertNotNull(MagangPenempatan::query()->find($active->id));
        $this->assertSame(1, $this->placementMails('Perubahan Penempatan Magang'));
        $this->assertSame(1, $this->placementMails('Pembatalan Penempatan Magang'));

        // Periode pengganti dapat dibuat pada rentang periode yang dibatalkan.
        $replacement = $this->service->create($peserta->id, $this->data(0, 4, ['ruangan_id' => $this->roomB->id, 'ci_id' => $this->ciB->id]));
        $this->assertSame(1, $replacement->period_number);
        $this->assertSame(2, $scheduled->fresh()->period_number);

        $completed = $this->service->create($this->readyPeserta('Kiki')->id, $this->data(-10, -2));
        $this->assertSame(MagangPenempatanStatus::Completed, $completed->effectiveStatus());
        $this->expectException(ValidationException::class);
        $this->service->cancel($completed->id, 'Tidak boleh dibatalkan.');
    }

    public function test_internship_period_must_cover_existing_placements_and_placement_lookup(): void
    {
        $peserta = $this->readyPeserta('Lina');
        $placement = $this->service->create($peserta->id, $this->data(0, 10));

        try {
            $this->service->setInternshipPeriod([$peserta->id], $this->day(5), $this->day(60));
            $this->fail('Masa magang yang tidak mencakup periode seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('berada di luar masa magang baru', $e->errors()['peserta_ids'][0]);
        }

        $this->assertSame(1, $this->service->setInternshipPeriod([$peserta->id], $this->day(-15), $this->day(90)));
        $this->assertSame($this->day(90), $peserta->fresh()->internship_end_date->toDateString());

        $found = $peserta->fresh()->placementOn(Carbon::today());
        $this->assertSame($placement->id, $found->id);
        $this->assertSame('Ruang Mawar', $found->ruangan->name);
        $this->assertSame('Ns. Andi', $found->ci->name);
        $this->assertNull($peserta->fresh()->placementOn(Carbon::today()->addDays(30)));
        $this->assertSame(1, $this->ciA->penempatanOn(Carbon::today())->count());
    }

    public function test_livewire_pages_create_bulk_cancel_and_set_internship_period(): void
    {
        $peserta = $this->readyPeserta('Maya');
        $other = $this->readyPeserta('Nina');
        $noPeriod = $this->paidPeserta('Oki');
        $noPeriod->update(['orientation_status' => MagangPesertaOrientasiStatus::Completed->value]);

        $this->get(route('magang.penempatan.index'))->assertOk()->assertSee('Penempatan Magang')->assertSee('Maya')->assertSee('Oki');

        Livewire::test(PenempatanIndex::class)
            ->set('selected', [$noPeriod->id])
            ->call('openInternship')
            ->set('internship_start_date', $this->day(0))
            ->set('internship_end_date', $this->day(45))
            ->call('saveInternship')
            ->assertHasNoErrors();
        $this->assertTrue($noPeriod->fresh()->hasInternshipPeriod());

        $show = Livewire::test(PenempatanShow::class, ['peserta' => $peserta->id])
            ->assertSee('Data Mahasiswa')
            ->assertSee('Belum ada penempatan aktif.')
            ->call('openCreate')
            ->assertSet('showForm', true)
            ->assertSet('start_date', $peserta->internship_start_date->toDateString())
            ->set('start_date', $this->day(1))
            ->set('end_date', $this->day(10))
            ->set('ruangan_id', $this->roomA->id)
            ->set('ci_id', $this->ciA->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false)
            ->assertSee('Ruang Mawar');

        $show->call('openCreate')
            ->set('start_date', $this->day(10))
            ->set('end_date', $this->day(20))
            ->assertSee('Periode bertabrakan dengan Periode 1');

        $placement = MagangPenempatan::query()->where('peserta_id', $peserta->id)->firstOrFail();
        $show->call('closeForm')
            ->call('openCancel', $placement->id)
            ->set('cancel_reason', 'abc')
            ->call('cancel')
            ->assertHasErrors('reason')
            ->set('cancel_reason', 'Ruangan sedang renovasi.')
            ->call('cancel')
            ->assertHasNoErrors()
            ->assertSee('Ruangan sedang renovasi.');
        $this->assertSame(MagangPenempatanStatus::Cancelled, $placement->fresh()->status);

        Livewire::test(PenempatanIndex::class)
            ->set('selected', [$peserta->id, $other->id])
            ->call('openBulk')
            ->set('bulk_start_date', $this->day(1))
            ->set('bulk_end_date', $this->day(10))
            ->set('bulk_ruangan_id', $this->roomB->id)
            ->set('bulk_ci_id', $this->ciB->id)
            ->assertSee('Berhasil · 2')
            ->call('bulkAssign')
            ->assertHasNoErrors()
            ->assertSet('selected', []);
        $this->assertSame(2, MagangPenempatan::query()->valid()->where('ruangan_id', $this->roomB->id)->count());

        Livewire::test(PenempatanIndex::class)->set('ci_id', $this->ciB->id)->assertSee('Maya')->assertSee('Nina')->assertDontSee('Oki');
        Livewire::test(PenempatanIndex::class)->call('setStatus', 'unplaced')->assertSee('Oki')->assertDontSee('Nina');

        Livewire::test(PesertaShow::class, ['peserta' => $peserta->id])->assertSee('Penempatan')->assertSee('Kelola Penempatan');
    }

    public function test_authorization_follows_permissions(): void
    {
        $peserta = $this->readyPeserta('Putri');
        $placement = $this->service->create($peserta->id, $this->data(1, 5));

        $this->actingAs($this->userWithRole('Verifikator Pembayaran'));
        $this->get(route('magang.penempatan.index'))->assertForbidden();

        $this->actingAs($this->userWithRole('Direktur'));
        $this->get(route('magang.penempatan.index'))->assertOk();
        $this->get(route('magang.penempatan.show', $peserta->id))->assertOk()->assertDontSee('wire:click="openCreate"', false);
        Livewire::test(PenempatanShow::class, ['peserta' => $peserta->id])->call('openCreate')->assertForbidden();
        Livewire::test(PenempatanShow::class, ['peserta' => $peserta->id])->call('openCancel', $placement->id)->assertForbidden();
        Livewire::test(PenempatanIndex::class)->set('selected', [$peserta->id])->call('openBulk')->assertForbidden();
    }

    public function test_clinical_instructor_master_crud_and_delete_guard(): void
    {
        Livewire::test(ClinicalInstructorsIndex::class)
            ->call('openCreate')
            ->set('name', 'Ns. Citra')
            ->set('identity_number', '198001012005012001')
            ->set('hospital_unit_id', $this->roomA->id)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertTrue(ClinicalInstructor::query()->where('name', 'Ns. Citra')->where('is_active', true)->exists());

        Livewire::test(ClinicalInstructorsIndex::class)
            ->call('openCreate')
            ->set('name', 'Duplikat')
            ->set('identity_number', '198001012005012001')
            ->call('save')
            ->assertHasErrors('identity_number');

        $this->service->create($this->readyPeserta('Rudi')->id, $this->data(1, 5));

        Livewire::test(ClinicalInstructorsIndex::class)
            ->call('confirmDelete', $this->ciA->id)
            ->call('delete');
        $this->assertNotNull(ClinicalInstructor::query()->find($this->ciA->id));

        $this->get(route('master-data.clinical-instructors'))->assertOk()->assertSee('Ns. Andi');
    }

    protected function placementMails(string $subject): int
    {
        return Mail::queued(TemplatedApplicationMail::class, fn (TemplatedApplicationMail $mail) => str_contains($mail->emailSubject, $subject))->count();
    }

    protected function expectPeriodError(MagangPeserta $peserta, MagangPenempatanData $data, string $message): void
    {
        try {
            $this->service->create($peserta->id, $data);
            $this->fail('Periode seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($message, $e->errors()['start_date'][0]);
        }
    }

    protected function day(int $offset): string
    {
        return Carbon::today()->addDays($offset)->toDateString();
    }

    /**
     * @param  array<string, string>  $overrides
     */
    protected function data(int $startOffset, int $endOffset, array $overrides = []): MagangPenempatanData
    {
        return MagangPenempatanData::fromArray(array_merge([
            'start_date' => $this->day($startOffset),
            'end_date' => $this->day($endOffset),
            'ruangan_id' => $this->roomA->id,
            'ci_id' => $this->ciA->id,
        ], $overrides));
    }

    protected function readyPeserta(string $name, string $campus = 'Universitas Hasanuddin'): MagangPeserta
    {
        $peserta = $this->paidPeserta($name, $campus);
        $peserta->update([
            'orientation_status' => MagangPesertaOrientasiStatus::Completed->value,
            'internship_start_date' => $this->day(-15),
            'internship_end_date' => $this->day(60),
        ]);

        return $peserta->fresh();
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->syncRoles([$role]);

        return $user;
    }

    protected function paidPeserta(string $name, string $campus = 'Universitas Hasanuddin'): MagangPeserta
    {
        $peserta = $this->verifiedPeserta($name, $campus);
        $this->determine($peserta)->update(['status' => MagangTagihanStatus::Paid->value, 'paid_at' => now()]);

        return $peserta->fresh();
    }

    protected function determine(MagangPeserta $peserta)
    {
        return app(MagangTariffService::class)->determine($peserta->id, MagangTariffDeterminationData::fromArray([
            'tariff_id' => $this->tariff->id,
        ]));
    }

    protected function verifiedPeserta(string $name, string $campus = 'Universitas Hasanuddin'): MagangPeserta
    {
        $peserta = $this->registerMany([$name], $campus)->peserta->first();
        $peserta->update(['status' => MagangPesertaStatus::Verified->value, 'verified_at' => now()]);

        return $peserta->fresh();
    }

    /**
     * @param  list<string>  $names
     */
    protected function registerMany(array $names, string $campusName = 'Universitas Hasanuddin')
    {
        $campus = Campus::query()->where('name', $campusName)->first()
            ?? Campus::factory()->create(['name' => $campusName, 'is_active' => true]);
        $program = StudyProgram::query()->where('campus_id', $campus->id)->first()
            ?? StudyProgram::factory()->create(['campus_id' => $campus->id, 'name' => 'Keperawatan', 'is_active' => true]);
        $pengantar = ServiceRequirement::query()->internship()->where('code', 'SURAT_PENGANTAR_KAMPUS')->firstOrFail();

        $participants = array_map(fn (string $name) => [
            'data' => MagangPesertaData::fromArray([
                'full_name' => $name,
                'nim' => 'C05'.random_int(1000000, 9999999),
                'gender' => 'male',
                'email' => strtolower($name).'@example.com',
                'education_level_id' => $this->level->id,
                'study_program_id' => $program->id,
            ]),
            'documents' => [
                $pengantar->id => UploadedFile::fake()->create('pengantar.pdf', 50, 'application/pdf'),
            ],
        ], $names);

        $surat = app(MagangSuratMasukService::class)->save(
            null,
            MagangSuratMasukData::fromArray([
                'letter_number' => random_int(1000, 9999).'/UNIV/X/2026',
                'letter_date' => now()->subDays(3)->toDateString(),
                'received_date' => now()->subDay()->toDateString(),
                'campus_id' => $campus->id,
                'subject' => 'Permohonan Praktik Kerja Lapangan',
            ]),
            UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            $participants,
        );

        return $surat->load('peserta');
    }
}
