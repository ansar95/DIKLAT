<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangKehadiranData;
use App\DTOs\Magang\MagangOrientasiData;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\DTOs\Magang\MagangTariffDeterminationData;
use App\Livewire\Magang\Orientasi\Form as OrientasiForm;
use App\Livewire\Magang\Orientasi\Index as OrientasiIndex;
use App\Livewire\Magang\Orientasi\Show as OrientasiShow;
use App\Livewire\Magang\Peserta\Show as PesertaShow;
use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangOrientasi;
use App\Models\Magang\MagangOrientasiHistory;
use App\Models\Magang\MagangOrientasiPeserta;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\BankAccount;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\Master\Tariff;
use App\Models\User;
use App\Services\Magang\MagangOrientasiService;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Magang\MagangTariffService;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangOrientasiEvent;
use App\Support\Enums\MagangOrientasiStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use App\Support\Enums\TariffCategory;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MagangOrientasiTest extends TestCase
{
    use RefreshDatabase;

    protected EducationLevel $level;

    protected BankAccount $bank;

    protected Tariff $tariff;

    protected MagangOrientasiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->bank = BankAccount::factory()->create(['is_active' => true, 'is_default' => true]);
        $this->tariff = Tariff::query()->create([
            'category' => TariffCategory::Internship->value,
            'service_id' => null,
            'code' => 'MAG-01',
            'name' => 'Magang Keperawatan',
            'amount' => 750000,
            'bank_account_id' => $this->bank->id,
            'effective_date' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);
        $this->service = app(MagangOrientasiService::class);
    }

    public function test_seeder_creates_permissions_and_email_templates(): void
    {
        foreach (['MAGANG_ORIENTATION_SCHEDULED', 'MAGANG_ORIENTATION_UPDATED', 'MAGANG_ORIENTATION_CANCELLED', 'MAGANG_ORIENTATION_RESCHEDULED'] as $code) {
            $this->assertTrue(EmailTemplate::query()->where('code', $code)->where('is_active', true)->exists(), $code);
        }

        $admin = $this->userWithRole('Admin Diklat');
        foreach (['view', 'create', 'edit', 'schedule', 'attendance', 'complete', 'cancel'] as $ability) {
            $this->assertTrue($admin->hasEffectivePermission('magang_orientation.'.$ability), $ability);
        }

        $direktur = $this->userWithRole('Direktur');
        $this->assertTrue($direktur->hasEffectivePermission('magang_orientation.view'));
        $this->assertFalse($direktur->hasEffectivePermission('magang_orientation.create'));
    }

    public function test_create_schedule_validates_and_generates_unique_code(): void
    {
        Livewire::test(OrientasiForm::class)
            ->set('date', now()->addDays(3)->toDateString())
            ->set('start_time', '12:00')
            ->set('end_time', '08:00')
            ->set('location', '')
            ->call('save', false)
            ->assertHasErrors(['end_time', 'location'])
            ->set('end_time', '14:00')
            ->set('location', 'Aula RSUD Daya')
            ->call('save', false)
            ->assertHasNoErrors();

        $first = MagangOrientasi::query()->firstOrFail();
        $this->assertSame('ORI-MAG-'.now()->year.'-000001', $first->code);
        $this->assertSame(MagangOrientasiStatus::Draft, $first->status);
        $this->assertSame('12:00', $first->startTime());
        $this->assertTrue(MagangOrientasiHistory::query()->where('orientasi_id', $first->id)->where('event', MagangOrientasiEvent::Created->value)->exists());

        $second = $this->schedule(publish: true);
        $this->assertSame('ORI-MAG-'.now()->year.'-000002', $second->code);
        $this->assertSame(MagangOrientasiStatus::Scheduled, $second->status);
    }

    public function test_ineligible_participants_show_clear_reasons(): void
    {
        $orientasi = $this->schedule();
        $notVerified = $this->registerMany(['Andi'])->peserta->first();
        $noTariff = $this->verifiedPeserta('Budi');
        $awaiting = $this->verifiedPeserta('Citra');
        $this->determine($awaiting)->update(['status' => MagangTagihanStatus::AwaitingVerification->value]);
        $unpaid = $this->verifiedPeserta('Dewi');
        $this->determine($unpaid);
        $ready = $this->paidPeserta('Eka');

        $this->assertStringContainsString('belum lolos verifikasi', $this->service->eligibilityReason($notVerified->fresh(), $orientasi));
        $this->assertStringContainsString('tarif belum ditetapkan', $this->service->eligibilityReason($noTariff->fresh(), $orientasi));
        $this->assertSame('Peserta belum dapat dijadwalkan karena pembayaran belum diverifikasi.', $this->service->eligibilityReason($awaiting->fresh(), $orientasi));
        $this->assertStringContainsString('pembayaran belum lunas', $this->service->eligibilityReason($unpaid->fresh(), $orientasi));
        $this->assertNull($this->service->eligibilityReason($ready->fresh(), $orientasi));

        Livewire::test(OrientasiShow::class, ['orientasi' => $orientasi->id])
            ->call('openAdd')
            ->assertSee('Eka')
            ->assertDontSee('pembayaran belum diverifikasi')
            ->set('addShowAll', true)
            ->assertSee('Peserta belum dapat dijadwalkan karena pembayaran belum diverifikasi.');
    }

    public function test_bulk_add_is_all_or_nothing_and_supports_multiple_institutions(): void
    {
        $orientasi = $this->schedule();
        $a = $this->paidPeserta('Fajar', 'Universitas Hasanuddin');
        $b = $this->paidPeserta('Gita', 'Universitas Muslim Indonesia');
        $unpaid = $this->verifiedPeserta('Hana');
        $this->determine($unpaid);

        Livewire::test(OrientasiShow::class, ['orientasi' => $orientasi->id])
            ->call('openAdd')
            ->set('selected', [$a->id, $unpaid->id])
            ->call('addParticipants')
            ->assertHasErrors(['peserta_ids'])
            ->assertSee('pembayaran belum lunas');

        $this->assertSame(0, MagangOrientasiPeserta::query()->count());

        Livewire::test(OrientasiShow::class, ['orientasi' => $orientasi->id])
            ->call('openAdd')
            ->set('selected', [$a->id, $b->id])
            ->call('addParticipants')
            ->assertHasNoErrors()
            ->assertSee('Universitas Hasanuddin')
            ->assertSee('Universitas Muslim Indonesia');

        $this->assertSame(2, $orientasi->keikutsertaanAktif()->count());
        $this->assertSame(MagangPesertaOrientasiStatus::Scheduled, $a->fresh()->orientation_status);
        $this->assertSame(2, MagangOrientasiHistory::query()->where('event', MagangOrientasiEvent::ParticipantAdded->value)->count());
        Mail::assertNotQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Jadwal Orientasi'));

        Livewire::test(OrientasiShow::class, ['orientasi' => $orientasi->id])
            ->call('openPublish')
            ->call('publish');

        $this->assertSame(MagangOrientasiStatus::Scheduled, $orientasi->fresh()->status);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Jadwal Orientasi Magang')
            && str_contains($mail->emailBody, 'Anda telah dijadwalkan mengikuti')
            && str_contains($mail->emailBody, 'Aula RSUD Daya'));
    }

    public function test_participant_cannot_join_two_active_schedules_and_cancelled_schedule_frees_them(): void
    {
        $date = now()->addDays(5)->toDateString();
        $first = $this->schedule(['date' => $date, 'start_time' => '08:00', 'end_time' => '12:00'], publish: true);
        $overlap = $this->schedule(['date' => $date, 'start_time' => '10:00', 'end_time' => '13:00']);
        $peserta = $this->paidPeserta('Indra');

        $this->service->addParticipants($first->id, [$peserta->id]);

        try {
            $this->service->addParticipants($overlap->id, [$peserta->id]);
            $this->fail('Peserta seharusnya tidak dapat dijadwalkan dua kali.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Peserta sudah memiliki jadwal orientasi pada tanggal/waktu tersebut.', implode(' ', $e->errors()['peserta_ids']));
        }

        Livewire::test(OrientasiShow::class, ['orientasi' => $first->id])
            ->call('openCancel')
            ->call('submitCancel')
            ->assertHasErrors(['reason'])
            ->set('cancelReason', 'Aula digunakan untuk kegiatan direksi.')
            ->call('submitCancel')
            ->assertHasNoErrors();

        $first->refresh();
        $this->assertSame(MagangOrientasiStatus::Cancelled, $first->status);
        $this->assertSame('Aula digunakan untuk kegiatan direksi.', $first->cancellation_reason);
        $this->assertSame(1, $first->keikutsertaan()->count());
        $this->assertSame(MagangPesertaOrientasiStatus::NotScheduled, $peserta->fresh()->orientation_status);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Pembatalan Jadwal Orientasi'));

        $this->assertSame(1, $this->service->addParticipants($overlap->id, [$peserta->id]));
    }

    public function test_attendance_completion_and_ready_for_placement(): void
    {
        $orientasi = $this->schedule(['date' => now()->toDateString()], publish: true);
        $present = $this->paidPeserta('Joko');
        $absent = $this->paidPeserta('Kiki');
        $this->service->addParticipants($orientasi->id, [$present->id, $absent->id]);
        [$presentRow, $absentRow] = [
            MagangOrientasiPeserta::query()->where('peserta_id', $present->id)->firstOrFail(),
            MagangOrientasiPeserta::query()->where('peserta_id', $absent->id)->firstOrFail(),
        ];

        $show = Livewire::test(OrientasiShow::class, ['orientasi' => $orientasi->id])
            ->call('quickAttendance', $presentRow->id, 'present')
            ->call('openComplete')
            ->assertSet('showComplete', false);

        $this->expectCompleteError($orientasi, 'Masih terdapat peserta yang belum memiliki status kehadiran.');

        $show->call('openAttendance', $absentRow->id)
            ->set('attendanceStatus', 'absent')
            ->set('attendanceNotes', 'Sakit')
            ->call('saveAttendance')
            ->assertHasNoErrors()
            ->call('openComplete')
            ->assertSet('showComplete', true)
            ->call('complete');

        $orientasi->refresh();
        $this->assertSame(MagangOrientasiStatus::Completed, $orientasi->status);
        $this->assertNotNull($orientasi->completed_at);
        $this->assertSame('Sakit', $absentRow->fresh()->notes);

        $present = $present->fresh(['tagihanAktif']);
        $this->assertSame(MagangPesertaOrientasiStatus::Completed, $present->orientation_status);
        $this->assertTrue($present->isReadyForPlacement());
        $this->assertTrue($present->progressSummary()['next']['placement_ready']);
        $this->assertSame(1, MagangPeserta::query()->readyForPlacement()->count());

        $summary = $this->service->summary();
        $this->assertSame([1, 1, 0], [$summary['present'], $summary['not_present'], $summary['scheduled_participants']]);

        $absent = $absent->fresh(['tagihanAktif']);
        $this->assertSame(MagangPesertaOrientasiStatus::Absent, $absent->orientation_status);
        $this->assertTrue($absent->canBeScheduledForOrientation());

        Livewire::test(PesertaShow::class, ['peserta' => $present->id])
            ->assertSee('Peserta telah menyelesaikan orientasi dan siap diproses untuk penempatan magang.')
            ->assertSee($orientasi->code);

        $this->expectException(ValidationException::class);
        $this->service->recordAttendance($absentRow->id, MagangKehadiranData::fromArray(['status' => 'present']));
    }

    public function test_attendance_is_not_allowed_before_orientation_date(): void
    {
        $orientasi = $this->schedule(['date' => now()->addDays(2)->toDateString()], publish: true);
        $peserta = $this->paidPeserta('Lina');
        $this->service->addParticipants($orientasi->id, [$peserta->id]);
        $row = MagangOrientasiPeserta::query()->firstOrFail();

        try {
            $this->service->recordAttendance($row->id, MagangKehadiranData::fromArray(['status' => 'present']));
            $this->fail('Kehadiran seharusnya ditolak sebelum tanggal orientasi.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('mulai tanggal pelaksanaan', $e->errors()['status'][0]);
        }

        $this->assertSame(MagangKehadiranStatus::Pending, $row->fresh()->attendance_status);
    }

    public function test_edit_records_changes_and_notifies_participants_but_completed_is_locked(): void
    {
        $orientasi = $this->schedule(['date' => now()->toDateString()], publish: true);
        $peserta = $this->paidPeserta('Mira');
        $this->service->addParticipants($orientasi->id, [$peserta->id]);

        Livewire::test(OrientasiForm::class, ['orientasi' => $orientasi->id])
            ->assertSet('location', 'Aula RSUD Daya')
            ->set('location', 'Ruang Rapat Lantai 3')
            ->set('change_note', 'Aula sedang direnovasi.')
            ->call('save')
            ->assertHasNoErrors();

        $history = MagangOrientasiHistory::query()->where('orientasi_id', $orientasi->id)->where('event', MagangOrientasiEvent::Updated->value)->firstOrFail();
        $this->assertSame(['from' => 'Aula RSUD Daya', 'to' => 'Ruang Rapat Lantai 3'], $history->changes['location']);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Perubahan Jadwal Orientasi')
            && str_contains($mail->emailBody, 'Ruang Rapat Lantai 3')
            && str_contains($mail->emailBody, 'Aula sedang direnovasi.'));

        $this->service->markRemainingPresent($orientasi->id);
        $this->service->complete($orientasi->id);

        $this->get(route('magang.orientasi.edit', $orientasi->id))->assertRedirect(route('magang.orientasi.show', $orientasi->id));

        $this->expectException(ValidationException::class);
        $this->service->update($orientasi->id, MagangOrientasiData::fromArray($this->scheduleData(['location' => 'Lain'])));
    }

    public function test_absent_participant_can_be_rescheduled_keeping_history(): void
    {
        $old = $this->schedule(['date' => now()->toDateString()], publish: true);
        $peserta = $this->paidPeserta('Nina');
        $this->service->addParticipants($old->id, [$peserta->id]);
        $oldRow = MagangOrientasiPeserta::query()->firstOrFail();
        $this->service->recordAttendance($oldRow->id, MagangKehadiranData::fromArray(['status' => 'absent']));
        $this->service->complete($old->id);
        $new = $this->schedule(['date' => now()->addWeek()->toDateString()], publish: true);

        Livewire::test(OrientasiShow::class, ['orientasi' => $old->id])
            ->assertSee('Jadwalkan Ulang')
            ->call('openReschedule', $oldRow->id)
            ->assertSet('showReschedule', true)
            ->set('targetOrientasiId', $new->id)
            ->set('rescheduleReason', 'Sakit saat orientasi pertama.')
            ->call('submitReschedule')
            ->assertHasNoErrors();

        $this->assertSame(MagangKehadiranStatus::Absent, $oldRow->fresh()->attendance_status);
        $this->assertNull($oldRow->fresh()->removed_at);
        $newRow = MagangOrientasiPeserta::query()->where('orientasi_id', $new->id)->firstOrFail();
        $this->assertSame($oldRow->id, $newRow->rescheduled_from_id);
        $this->assertSame(MagangPesertaOrientasiStatus::Scheduled, $peserta->fresh()->orientation_status);
        $this->assertSame(2, MagangOrientasiHistory::query()->where('event', MagangOrientasiEvent::ParticipantRescheduled->value)->count());
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Jadwal Ulang Orientasi')
            && str_contains($mail->emailBody, $old->code));
    }

    public function test_participant_can_be_moved_and_removed_with_history(): void
    {
        $first = $this->schedule(publish: true);
        $second = $this->schedule(['date' => now()->addDays(10)->toDateString()]);
        $a = $this->paidPeserta('Oki');
        $b = $this->paidPeserta('Putri');
        $this->service->addParticipants($first->id, [$a->id, $b->id]);
        $rowA = MagangOrientasiPeserta::query()->where('peserta_id', $a->id)->firstOrFail();
        $rowB = MagangOrientasiPeserta::query()->where('peserta_id', $b->id)->firstOrFail();

        $this->service->reschedule($rowA->id, $second->id, 'Bentrok jadwal kampus.');
        $this->assertSame(MagangOrientasiPeserta::REMOVAL_RESCHEDULED, $rowA->fresh()->removal_type);
        $this->assertSame(1, $second->keikutsertaanAktif()->count());

        Livewire::test(OrientasiShow::class, ['orientasi' => $first->id])
            ->call('openRemove', $rowB->id)
            ->set('removeReason', 'Mengundurkan diri.')
            ->call('removeParticipant')
            ->assertSee('Riwayat Peserta')
            ->assertSee('Mengundurkan diri.');

        $this->assertNotNull($rowB->fresh()->removed_at);
        $this->assertSame(0, $first->keikutsertaanAktif()->count());
        $this->assertSame(2, $first->keikutsertaan()->count());
        $this->assertSame(MagangPesertaOrientasiStatus::NotScheduled, $b->fresh()->orientation_status);
        $this->assertTrue(MagangOrientasiHistory::query()->where('event', MagangOrientasiEvent::ParticipantRemoved->value)->where('peserta_id', $b->id)->exists());
    }

    public function test_index_pages_and_assign_from_ready_list(): void
    {
        $orientasi = $this->schedule(['date' => now()->toDateString()], publish: true);
        $peserta = $this->paidPeserta('Rina');

        Livewire::test(OrientasiIndex::class)
            ->assertSee('Jadwal Hari Ini')
            ->assertSee($orientasi->code)
            ->assertSee('Aula RSUD Daya')
            ->call('setView', 'kalender')
            ->assertSee($orientasi->code)
            ->call('setView', 'siap')
            ->assertSee('Rina')
            ->call('openAssign', $peserta->id)
            ->call('assign')
            ->assertHasErrors(['assignTargetId'])
            ->set('assignTargetId', $orientasi->id)
            ->call('assign')
            ->assertHasNoErrors()
            ->assertRedirect(route('magang.orientasi.show', $orientasi->id));

        $this->assertSame(MagangPesertaOrientasiStatus::Scheduled, $peserta->fresh()->orientation_status);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Jadwal Orientasi Magang'));

        $this->get(route('magang.orientasi.index'))->assertOk()->assertSee('Orientasi Magang');
        $this->get(route('magang.orientasi.show', $orientasi->id))->assertOk()->assertSee('Rina');
        $this->get(route('magang.orientasi.create'))->assertOk();
    }

    public function test_authorization_follows_permissions(): void
    {
        $orientasi = $this->schedule();

        $this->actingAs($this->userWithRole('Verifikator Pembayaran'));
        $this->get(route('magang.orientasi.index'))->assertForbidden();

        $this->actingAs($this->userWithRole('Direktur'));
        $this->get(route('magang.orientasi.index'))->assertOk();
        $this->get(route('magang.orientasi.show', $orientasi->id))->assertOk()->assertDontSee('wire:click="openAdd"', false);
        $this->get(route('magang.orientasi.create'))->assertForbidden();
        Livewire::test(OrientasiShow::class, ['orientasi' => $orientasi->id])->call('openAdd')->assertForbidden();
    }

    public function test_peserta_card_shows_not_scheduled_state(): void
    {
        $peserta = $this->paidPeserta('Sari');

        Livewire::test(PesertaShow::class, ['peserta' => $peserta->id])
            ->assertSee('Orientasi')
            ->assertSee('BELUM DIJADWALKAN')
            ->assertSee('Jadwalkan Orientasi');
    }

    protected function expectCompleteError(MagangOrientasi $orientasi, string $message): void
    {
        try {
            $this->service->complete($orientasi->id);
            $this->fail('Orientasi seharusnya belum dapat diselesaikan.');
        } catch (ValidationException $e) {
            $this->assertSame($message, $e->errors()['status'][0]);
        }
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    protected function scheduleData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Orientasi Peserta Magang',
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'location' => 'Aula RSUD Daya',
            'notes' => 'Membawa identitas diri.',
        ], $overrides);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    protected function schedule(array $overrides = [], bool $publish = false): MagangOrientasi
    {
        return $this->service->create(MagangOrientasiData::fromArray($this->scheduleData($overrides)), $publish);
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
