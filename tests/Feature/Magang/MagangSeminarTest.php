<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangKehadiranData;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSeminarDecisionData;
use App\DTOs\Magang\MagangSeminarJadwalData;
use App\DTOs\Magang\MagangSeminarPengajuanData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Livewire\Magang\Peserta\Show as PesertaShow;
use App\Livewire\Magang\Seminar\Index as SeminarIndex;
use App\Livewire\Magang\Seminar\JadwalForm;
use App\Livewire\Magang\Seminar\JadwalShow;
use App\Livewire\Magang\Seminar\Pilihan;
use App\Livewire\Magang\Seminar\Show as SeminarShow;
use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarHistory;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarJadwalPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Services\Magang\MagangSeminarJadwalService;
use App\Services\Magang\MagangSeminarService;
use App\Services\Magang\MagangSuratMasukService;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangSeminarEvent;
use App\Support\Enums\MagangSeminarJadwalStatus;
use App\Support\Enums\MagangSeminarStatus;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MagangSeminarTest extends TestCase
{
    use RefreshDatabase;

    protected EducationLevel $level;

    protected MagangSeminarService $service;

    protected MagangSeminarJadwalService $jadwal;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->service = app(MagangSeminarService::class);
        $this->jadwal = app(MagangSeminarJadwalService::class);
        $this->admin = $this->userWithRole('Admin Diklat');
        $this->actingAs($this->admin);
    }

    public function test_seeder_creates_permissions_and_email_templates(): void
    {
        foreach (['view', 'create', 'verify', 'schedule', 'attendance', 'complete', 'cancel'] as $ability) {
            $this->assertTrue($this->admin->hasEffectivePermission('magang_seminar.'.$ability), $ability);
        }

        $direktur = $this->userWithRole('Direktur');
        $this->assertTrue($direktur->hasEffectivePermission('magang_seminar.view'));
        $this->assertFalse($direktur->hasEffectivePermission('magang_seminar.verify'));
        $this->assertTrue($this->userWithRole('Pemohon Magang')->hasEffectivePermission('magang_portal.seminar'));

        $this->assertSame(8, EmailTemplate::query()->where('code', 'like', 'MAGANG_SEMINAR_%')->count());
    }

    public function test_choose_not_participating_is_ready_for_completion_letter(): void
    {
        $peserta = $this->finalPeserta('Ani');

        $this->assertSame(['yes', 'no'], $this->service->availableOptions($this->service->findPeserta($peserta->id)));

        $pengajuan = $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_NO);

        $this->assertSame(MagangSeminarStatus::NotParticipating, $pengajuan->status);
        $this->assertSame($this->admin->id, $pengajuan->chosen_by);
        $this->assertNotNull($pengajuan->chosen_at);
        $this->assertNull($pengajuan->submitted_at);
        $this->assertSame(0, MagangSeminarJadwalPeserta::query()->count());

        $fresh = $this->service->findPeserta($peserta->id);
        $this->assertTrue($this->service->completionReadiness($fresh)['ready']);
        $this->assertSame(['yes'], $this->service->availableOptions($fresh));
        $this->assertSame(
            ['Penilaian Akhir Selesai', 'Tidak Mengikuti Seminar', 'Siap Surat Keterangan Selesai'],
            array_column($this->service->timeline($fresh), 'title'),
        );
        $this->assertSame([MagangSeminarEvent::OptionChosen], MagangSeminarHistory::query()->pluck('event')->all());
        $this->assertSame(0, $this->queuedCount('Seminar'));

        // Peserta tetap dapat berubah pikiran: pilihan lama tersimpan sebagai riwayat.
        $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_YES, new MagangSeminarPengajuanData('Asuhan Keperawatan Pasien DM', null));
        $this->assertSame(2, MagangSeminarPengajuan::query()->where('peserta_id', $peserta->id)->count());
        $this->assertFalse($pengajuan->fresh()->is_current);
        $this->assertFalse($this->service->completionReadiness($this->service->findPeserta($peserta->id))['ready']);
    }

    public function test_seminar_cannot_be_chosen_before_final_assessment(): void
    {
        $peserta = $this->peserta('Bayu');

        $this->assertValidationError(
            fn () => $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_NO),
            'option',
            'Seminar belum dapat diajukan karena penilaian akhir magang belum selesai.',
        );
        $this->assertSame(0, MagangSeminarPengajuan::query()->count());

        Livewire::test(Pilihan::class, ['peserta' => $peserta->id])
            ->assertOk()
            ->assertSee('Seminar belum dapat diajukan karena penilaian akhir magang belum selesai.')
            ->assertDontSee('Ya, Ajukan Seminar');
    }

    public function test_submission_revision_resubmission_and_approval(): void
    {
        $peserta = $this->finalPeserta('Citra');

        $this->assertValidationError(
            fn () => $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_YES, new MagangSeminarPengajuanData('', null)),
            'title',
            'Judul seminar wajib diisi.',
        );

        $pengajuan = $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_YES, new MagangSeminarPengajuanData('Edukasi Pasien Hipertensi', 'Kelompok A'));
        $this->assertSame(MagangSeminarStatus::Submitted, $pengajuan->status);
        $this->assertSame(1, $this->queuedCount('Pengajuan Seminar Magang Diterima'));

        $this->service->save($pengajuan->id, new MagangSeminarPengajuanData('Edukasi Pasien Hipertensi di Poli', 'Kelompok A'));
        $this->assertSame('Edukasi Pasien Hipertensi di Poli', $pengajuan->fresh()->title);

        $this->assertValidationError(
            fn () => $this->service->decide($pengajuan->id, new MagangSeminarDecisionData('revision', null)),
            'notes',
            'Catatan revisi wajib diisi.',
        );

        $this->service->decide($pengajuan->id, new MagangSeminarDecisionData('revision', 'Perjelas ruang lingkup.'));
        $pengajuan->refresh();
        $this->assertSame(MagangSeminarStatus::RevisionRequired, $pengajuan->status);
        $this->assertSame(1, $pengajuan->revision_count);
        $this->assertSame('Perjelas ruang lingkup.', $pengajuan->revision_notes);
        $this->assertSame(1, $this->queuedCount('Perlu Revisi'));

        $this->service->save($pengajuan->id, new MagangSeminarPengajuanData('Edukasi Pasien Hipertensi Rawat Jalan', null));
        $this->assertSame(MagangSeminarStatus::Submitted, $pengajuan->fresh()->status);
        $this->assertSame(2, $this->queuedCount('Pengajuan Seminar Magang Diterima'));

        $this->service->decide($pengajuan->id, new MagangSeminarDecisionData('approve', null));
        $pengajuan->refresh();
        $this->assertSame(MagangSeminarStatus::Approved, $pengajuan->status);
        $this->assertSame($this->admin->id, $pengajuan->approved_by);
        $this->assertSame(1, $this->queuedCount('Disetujui'));

        $this->assertValidationError(
            fn () => $this->service->save($pengajuan->id, new MagangSeminarPengajuanData('Judul baru setelah disetujui', null)),
            'title',
            'tidak dapat diubah',
        );

        $this->assertSame(
            [MagangSeminarEvent::OptionChosen, MagangSeminarEvent::Submitted, MagangSeminarEvent::Updated, MagangSeminarEvent::RevisionRequested, MagangSeminarEvent::Resubmitted, MagangSeminarEvent::Approved],
            MagangSeminarHistory::query()->orderBy('occurred_at')->pluck('event')->all(),
        );
    }

    public function test_rejection_keeps_history_and_resubmission_follows_config(): void
    {
        $peserta = $this->finalPeserta('Dewi');
        $pengajuan = $this->submit($peserta);

        $this->assertValidationError(
            fn () => $this->service->decide($pengajuan->id, new MagangSeminarDecisionData('reject', ' ')),
            'notes',
            'Alasan penolakan wajib diisi.',
        );

        $this->service->decide($pengajuan->id, new MagangSeminarDecisionData('reject', 'Topik tidak relevan dengan unit.'));
        $pengajuan->refresh();
        $this->assertSame(MagangSeminarStatus::Rejected, $pengajuan->status);
        $this->assertSame('Topik tidak relevan dengan unit.', $pengajuan->rejection_reason);
        $this->assertSame($this->admin->id, $pengajuan->rejected_by);
        $this->assertSame(1, $this->queuedCount('Ditolak'));

        $fresh = $this->service->findPeserta($peserta->id);
        $this->assertSame(['no'], $this->service->availableOptions($fresh));
        $this->assertFalse($this->service->completionReadiness($fresh)['ready']);
        $this->assertValidationError(
            fn () => $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_YES, new MagangSeminarPengajuanData('Topik baru yang relevan', null)),
            'option',
            'tidak dapat diubah',
        );

        config(['diklat.magang.seminar.allow_resubmission_after_rejection' => true]);
        $second = $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_YES, new MagangSeminarPengajuanData('Topik baru yang relevan', null));

        $this->assertSame(MagangSeminarStatus::Submitted, $second->status);
        $this->assertFalse($pengajuan->fresh()->is_current);
        $this->assertSame(MagangSeminarStatus::Rejected, $pengajuan->fresh()->status);
        $this->assertSame(2, MagangSeminarPengajuan::query()->where('peserta_id', $peserta->id)->count());
    }

    public function test_bulk_scheduling_is_atomic_and_prevents_overlap(): void
    {
        $a = $this->approvedPeserta('Eka');
        $b = $this->approvedPeserta('Fajar');
        $pending = $this->finalPeserta('Gita');
        $this->submit($pending);

        $first = $this->jadwal->create($this->jadwalData(0, '09:00', '11:00'));
        $this->assertMatchesRegularExpression('/^SEM-MAG-\d{4}-\d{6}$/', $first->code);
        $this->assertSame(MagangSeminarJadwalStatus::Draft, $first->status);

        try {
            $this->jadwal->addParticipants($first->id, [$a->id, $b->id, $pending->id]);
            $this->fail('Penjadwalan massal seharusnya gagal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('peserta_ids', $e->errors());
            $this->assertStringContainsString('Gita', implode(' ', $e->errors()['peserta_ids']));
        }
        $this->assertSame(0, MagangSeminarJadwalPeserta::query()->count());

        $this->assertSame(2, $this->jadwal->addParticipants($first->id, [$a->id, $b->id]));
        $this->assertSame(MagangSeminarStatus::Scheduled, $a->seminarAktif()->firstOrFail()->status);

        $overlap = $this->jadwal->create($this->jadwalData(0, '10:00', '12:00'), publish: true);
        $this->assertValidationError(fn () => $this->jadwal->addParticipants($overlap->id, [$a->id]), 'peserta_ids', 'bentrok');

        $this->assertNotSame($first->code, $overlap->code);
        $this->assertNotSame($a->registration_number, $first->code);
    }

    public function test_attendance_completion_absence_and_reschedule_with_new_row(): void
    {
        $a = $this->approvedPeserta('Hana');
        $b = $this->approvedPeserta('Irfan');
        $jadwal = $this->jadwal->create($this->jadwalData(0, '08:00', '10:00'), publish: true);
        $this->jadwal->addParticipants($jadwal->id, [$a->id, $b->id]);
        $this->assertSame(2, $this->queuedCount('Jadwal Seminar Magang'));

        $this->assertValidationError(fn () => $this->jadwal->complete($jadwal->id), 'status', 'belum memiliki status kehadiran');

        $rowA = MagangSeminarJadwalPeserta::query()->where('peserta_id', $a->id)->firstOrFail();
        $rowB = MagangSeminarJadwalPeserta::query()->where('peserta_id', $b->id)->firstOrFail();
        $this->jadwal->recordAttendance($rowA->id, MagangKehadiranData::fromArray(['status' => 'present', 'attended_at' => '08:05']));
        $this->jadwal->recordAttendance($rowB->id, MagangKehadiranData::fromArray(['status' => 'absent', 'notes' => 'Sakit']));

        $this->jadwal->complete($jadwal->id);

        $this->assertSame(MagangSeminarJadwalStatus::Completed, $jadwal->fresh()->status);
        $this->assertSame(MagangSeminarStatus::Completed, $a->seminarAktif()->firstOrFail()->status);
        $this->assertSame(MagangSeminarStatus::Absent, $b->seminarAktif()->firstOrFail()->status);
        $this->assertTrue($this->service->completionReadiness($this->service->findPeserta($a->id))['ready']);
        $this->assertFalse($this->service->completionReadiness($this->service->findPeserta($b->id))['ready']);
        $this->assertSame(1, $this->queuedCount('Seminar Magang Selesai'));

        $this->assertValidationError(
            fn () => $this->jadwal->reschedule($rowA->id, $jadwal->id),
            'target_jadwal_id',
            'Hanya peserta Tidak Hadir',
        );

        $next = $this->jadwal->create($this->jadwalData(3, '08:00', '10:00'), publish: true);
        $newRow = $this->jadwal->reschedule($rowB->id, $next->id, 'Sakit pada jadwal pertama');

        $this->assertNotSame($rowB->id, $newRow->id);
        $this->assertSame($rowB->id, $newRow->rescheduled_from_id);
        $this->assertSame($next->id, $newRow->jadwal_id);
        // Baris pada jadwal yang sudah selesai tetap utuh sebagai riwayat (Tidak Hadir).
        $this->assertNull($rowB->fresh()->removal_type);
        $this->assertSame(MagangKehadiranStatus::Absent, $rowB->fresh()->attendance());
        $this->assertSame($jadwal->id, $rowB->fresh()->jadwal_id);
        $this->assertSame(MagangSeminarJadwalStatus::Completed, $jadwal->fresh()->status);
        $this->assertSame(MagangSeminarStatus::Scheduled, $b->seminarAktif()->firstOrFail()->status);
    }

    public function test_cancel_requires_reason_and_returns_participants_to_schedulable(): void
    {
        $a = $this->approvedPeserta('Joko');
        $jadwal = $this->jadwal->create($this->jadwalData(2, '13:00', '15:00'), publish: true);
        $this->jadwal->addParticipants($jadwal->id, [$a->id]);

        $this->assertValidationError(fn () => $this->jadwal->cancel($jadwal->id, ' '), 'reason', 'Alasan pembatalan wajib diisi.');

        $this->jadwal->cancel($jadwal->id, 'Ruang seminar dipakai akreditasi.');

        $jadwal->refresh();
        $this->assertSame(MagangSeminarJadwalStatus::Cancelled, $jadwal->status);
        $this->assertSame('Ruang seminar dipakai akreditasi.', $jadwal->cancellation_reason);
        $this->assertSame(MagangSeminarStatus::Approved, $a->seminarAktif()->firstOrFail()->status);
        $this->assertSame([$a->id], $this->jadwal->readyPeserta()->pluck('id')->all());
        $this->assertSame(1, $this->queuedCount('Pembatalan Jadwal Seminar Magang'));

        $other = $this->jadwal->create($this->jadwalData(2, '13:00', '15:00'), publish: true);
        $this->assertSame(1, $this->jadwal->addParticipants($other->id, [$a->id]));
    }

    public function test_portal_owner_can_choose_while_other_users_are_forbidden(): void
    {
        $owner = $this->userWithRole('Pemohon Magang');
        $peserta = $this->finalPeserta('Kiki');
        $peserta->suratMasuk()->update(['portal_user_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(Pilihan::class, ['peserta' => $peserta->id])
            ->assertOk()
            ->assertSee('Seminar bersifat opsional')
            ->call('chooseNo')
            ->assertHasNoErrors()
            ->assertSee('Peserta memilih tidak mengikuti seminar.');

        $this->assertSame($owner->id, MagangSeminarPengajuan::query()->firstOrFail()->chosen_by);

        $this->actingAs($owner)
            ->get(route('magang.portal.seminar', $peserta))
            ->assertOk()
            ->assertSee('Anda memilih tidak mengikuti seminar. Proses dapat dilanjutkan ke Surat Keterangan Selesai Magang.');
        $this->get(route('magang.portal.show', $peserta->suratMasuk()->firstOrFail()))->assertOk()->assertSee(route('magang.portal.seminar', $peserta));
        $this->actingAs($this->admin);

        Livewire::actingAs($this->userWithRole('Pemohon Magang'))
            ->test(Pilihan::class, ['peserta' => $peserta->id])
            ->assertForbidden();

        Livewire::actingAs($owner)->test(SeminarIndex::class)->assertForbidden();
    }

    public function test_livewire_pages_cover_submission_verification_and_scheduling(): void
    {
        $peserta = $this->finalPeserta('Lina');

        Livewire::test(Pilihan::class, ['peserta' => $peserta->id])
            ->assertSee('Ya, Ajukan Seminar')
            ->assertSee('Tidak Mengikuti Seminar')
            ->call('openYes')
            ->set('seminar_title', 'Abc')
            ->call('submitYes')
            ->assertHasErrors(['title'])
            ->set('seminar_title', 'Pencegahan Infeksi Nosokomial')
            ->call('submitYes')
            ->assertHasNoErrors()
            ->assertSee('Diajukan');

        $pengajuan = MagangSeminarPengajuan::query()->firstOrFail();

        Livewire::test(SeminarShow::class, ['pengajuan' => $pengajuan->id])
            ->assertOk()
            ->assertSee('Pencegahan Infeksi Nosokomial')
            ->call('openDecision', 'reject')
            ->call('submitDecision')
            ->assertHasErrors(['notes'])
            ->call('openDecision', 'approve')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame(MagangSeminarStatus::Approved, $pengajuan->fresh()->status);

        Livewire::test(JadwalForm::class)
            ->set('date', Carbon::today()->toDateString())
            ->set('start_time', '09:00')
            ->set('end_time', '11:00')
            ->set('location', 'Aula DIKLAT')
            ->call('save', true)
            ->assertHasNoErrors();

        $jadwal = MagangSeminarJadwal::query()->firstOrFail();
        $this->assertSame(MagangSeminarJadwalStatus::Scheduled, $jadwal->status);

        Livewire::test(SeminarIndex::class)
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Lina')
            ->call('setView', 'siap')
            ->assertSee('Pencegahan Infeksi Nosokomial')
            ->set('readySelected', [$peserta->id])
            ->call('openAssign')
            ->set('assignTargetId', $jadwal->id)
            ->call('assign')
            ->assertHasNoErrors()
            ->assertRedirect(route('magang.seminar.jadwal.show', $jadwal));

        $row = MagangSeminarJadwalPeserta::query()->firstOrFail();

        Livewire::test(JadwalShow::class, ['jadwal' => $jadwal->id])
            ->assertOk()
            ->assertSee($jadwal->code)
            ->call('quickAttendance', $row->id, 'present')
            ->call('openComplete')
            ->call('complete')
            ->assertHasNoErrors();

        $this->assertSame(MagangSeminarStatus::Completed, $pengajuan->fresh()->status);

        Livewire::test(SeminarIndex::class)->call('setView', 'jadwal')->assertSee($jadwal->code);

        Livewire::test(PesertaShow::class, ['peserta' => $peserta->id])
            ->assertOk()
            ->assertSee('Seminar (Opsional)')
            ->assertSee($jadwal->code)
            ->assertSee('SIAP SURAT KETERANGAN SELESAI');
    }

    protected function queuedCount(string $subjectFragment): int
    {
        return Mail::queued(TemplatedApplicationMail::class, fn (TemplatedApplicationMail $mail) => str_contains($mail->emailSubject, $subjectFragment))->count();
    }

    protected function submit(MagangPeserta $peserta, string $title = 'Manajemen Nyeri Pasien Pasca Operasi'): MagangSeminarPengajuan
    {
        return $this->service->choose($peserta->id, MagangSeminarPengajuan::OPTION_YES, new MagangSeminarPengajuanData($title, null));
    }

    protected function approvedPeserta(string $name): MagangPeserta
    {
        $peserta = $this->finalPeserta($name);
        $this->service->decide($this->submit($peserta)->id, new MagangSeminarDecisionData('approve', null));

        return $peserta;
    }

    protected function jadwalData(int $dayOffset, string $start, string $end): MagangSeminarJadwalData
    {
        return MagangSeminarJadwalData::fromArray([
            'date' => Carbon::today()->addDays($dayOffset)->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'location' => 'Aula DIKLAT',
        ]);
    }

    protected function finalPeserta(string $name): MagangPeserta
    {
        $peserta = $this->peserta($name);

        MagangPenilaianAkhir::query()->create([
            'peserta_id' => $peserta->id,
            'status' => MagangPenilaianAkhirStatus::Completed->value,
            'method' => 'yes_no',
            'final_notes' => 'Peserta disiplin.',
            'created_by' => $this->admin->id,
            'finalized_at' => now(),
            'finalized_by' => $this->admin->id,
        ]);

        return $peserta;
    }

    protected function assertValidationError(callable $callback, string $key, string $message): void
    {
        try {
            $callback();
            $this->fail("Seharusnya gagal validasi pada [{$key}].");
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey($key, $errors, json_encode($errors));
            $this->assertStringContainsString($message, implode(' | ', $errors[$key]));
        }
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->syncRoles([$role]);

        return $user;
    }

    protected function peserta(string $name): MagangPeserta
    {
        $campus = Campus::query()->first() ?? Campus::factory()->create(['name' => 'Universitas Hasanuddin', 'is_active' => true]);
        $program = StudyProgram::query()->where('campus_id', $campus->id)->first()
            ?? StudyProgram::factory()->create(['campus_id' => $campus->id, 'name' => 'Keperawatan', 'is_active' => true]);
        $pengantar = ServiceRequirement::query()->internship()->where('code', 'SURAT_PENGANTAR_KAMPUS')->firstOrFail();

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
            [[
                'data' => MagangPesertaData::fromArray([
                    'full_name' => $name,
                    'nim' => 'C05'.random_int(1000000, 9999999),
                    'gender' => 'female',
                    'email' => strtolower($name).'@example.com',
                    'education_level_id' => $this->level->id,
                    'study_program_id' => $program->id,
                ]),
                'documents' => [
                    $pengantar->id => UploadedFile::fake()->create('pengantar.pdf', 50, 'application/pdf'),
                ],
            ]],
        );

        return $surat->load('peserta')->peserta->first();
    }
}
