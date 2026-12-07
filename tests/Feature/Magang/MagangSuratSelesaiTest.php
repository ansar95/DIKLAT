<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Livewire\Magang\SuratSelesai\Show;
use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Models\Magang\MagangSuratSelesai;
use App\Models\Magang\MagangSuratSelesaiHistory;
use App\Models\Magang\MagangTagihan;
use App\Models\Master\Campus;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\EducationLevel;
use App\Models\Master\HospitalUnit;
use App\Models\Master\LetterTemplate;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\Signatory;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Services\Magang\MagangCompletionEligibilityService;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Magang\MagangSuratSelesaiService;
use App\Support\Enums\LetterType;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangSeminarStatus;
use App\Support\Enums\MagangSuratSelesaiEvent;
use App\Support\Enums\MagangSuratSelesaiStatus;
use Database\Seeders\MagangSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MagangSuratSelesaiTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected EducationLevel $level;

    protected HospitalUnit $room;

    protected ClinicalInstructor $ci;

    protected Signatory $signatory;

    protected LetterTemplate $template;

    protected MagangSuratSelesaiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->room = HospitalUnit::factory()->create(['name' => 'Ruang Mawar', 'is_active' => true]);
        $this->ci = ClinicalInstructor::query()->create(['name' => 'Ns. Andi', 'is_active' => true]);
        $this->signatory = Signatory::factory()->create([
            'name' => 'dr. Direktur Daya',
            'nip' => '197001011990031001',
            'position' => 'Direktur RSUD Daya',
            'valid_from' => null,
            'valid_until' => null,
        ]);
        $this->template = LetterTemplate::query()->create([
            'service_id' => null,
            'letter_type' => LetterType::MagangCompletion->value,
            'name' => 'Surat Keterangan Selesai Magang',
            'version' => '2.1',
            'is_active' => true,
            'body' => '<p class="judul-surat">SURAT KETERANGAN SELESAI MAGANG</p><p>Nomor: {{nomor_surat}}</p>'
                .'<p>{{nama_pemohon}} ({{nim}}) dari {{nama_institusi}} telah magang {{tanggal_mulai_magang}} s.d. {{tanggal_selesai_magang}} ({{total_durasi_magang}}).</p>'
                .'<p>Nilai {{nilai_akhir}} predikat {{predikat}}.</p><script>alert(1)</script><p>{{qr_code}}</p>',
        ]);

        $this->service = app(MagangSuratSelesaiService::class);
        $this->admin = $this->userWithRole('Admin Diklat');
        $this->actingAs($this->admin);
    }

    public function test_cannot_issue_when_final_assessment_not_finalized(): void
    {
        $peserta = $this->eligiblePeserta('Ani', 'no');
        MagangPenilaianAkhir::query()->where('peserta_id', $peserta->id)->update(['status' => MagangPenilaianAkhirStatus::InProgress->value]);

        $check = app(MagangCompletionEligibilityService::class)->canIssueCertificate($this->service->findPeserta($peserta->id));
        $this->assertFalse($check['eligible']);
        $this->assertSame('Surat belum dapat diterbitkan karena Penilaian Akhir Magang belum diselesaikan.', $check['reason']);

        $this->assertValidationError(fn () => $this->service->issue($peserta->id, $this->signatory->id), 'surat', 'Penilaian Akhir Magang belum diselesaikan');
        $this->assertSame(0, MagangSuratSelesai::query()->count());
    }

    public function test_cannot_issue_when_participating_seminar_is_not_finished(): void
    {
        $peserta = $this->eligiblePeserta('Budi', MagangSeminarStatus::Scheduled->value);

        $this->assertValidationError(fn () => $this->service->issue($peserta->id, $this->signatory->id), 'surat', 'seminar peserta masih berstatus "Terjadwal"');

        // Periode penempatan yang masih aktif juga menghalangi penerbitan.
        $other = $this->eligiblePeserta('Citra', 'no');
        MagangPenempatan::query()->where('peserta_id', $other->id)->update(['end_date' => Carbon::today()->addDays(3)->toDateString()]);
        $check = $this->service->eligibility($this->service->findPeserta($other->id));
        $this->assertSame('Surat belum dapat diterbitkan karena peserta masih memiliki periode penempatan yang aktif.', $check['reason']);
    }

    public function test_peserta_not_attending_seminar_can_be_issued(): void
    {
        $peserta = $this->eligiblePeserta('Dewi', 'no');

        $surat = $this->service->issue($peserta->id, $this->signatory->id);

        $this->assertSame(MagangSuratSelesaiStatus::Issued, $surat->status);
        $this->assertTrue(Storage::disk('local')->exists($surat->file_path));
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($surat->file_path));
        $this->assertStringContainsString('Dewi', $surat->body_html);
        $this->assertStringNotContainsString('<script', $surat->body_html);
        $this->assertStringContainsString('data:image/png;base64,', $surat->body_html);
        $this->assertSame('60 hari', $surat->snapshot('total_durasi_magang'));
        $this->assertSame(85.0, $surat->nilai_akhir);
        $this->assertSame('A', $surat->predikat);
        $this->assertSame($peserta->id, $surat->active_key);
        $this->assertSame(1, Mail::queued(TemplatedApplicationMail::class, fn (TemplatedApplicationMail $mail) => $mail->emailSubject === 'Surat Keterangan Selesai Magang - RSUD Daya Kota Makassar'
            && count($mail->fileAttachments) === 1)->count());
        $this->assertSame(
            ['created', 'template_selected', 'issued', 'pdf_generated', 'emailed'],
            MagangSuratSelesaiHistory::query()->where('surat_id', $surat->id)->orderBy('occurred_at')->get()->map(fn ($h) => $h->event->value)->all(),
        );
    }

    public function test_peserta_with_completed_seminar_can_be_issued(): void
    {
        $peserta = $this->eligiblePeserta('Eka', MagangSeminarStatus::Completed->value);

        $this->assertTrue($this->service->eligibility($this->service->findPeserta($peserta->id))['eligible']);
        $this->assertSame(MagangSuratSelesaiStatus::Issued, $this->service->issue($peserta->id, $this->signatory->id)->status);
    }

    public function test_letter_numbers_are_unique_and_sequential(): void
    {
        $first = $this->service->issue($this->eligiblePeserta('Fajar', 'no')->id, $this->signatory->id);
        $second = $this->service->issue($this->eligiblePeserta('Gita', 'no')->id, $this->signatory->id);

        $year = now()->year;
        $this->assertSame("SKSM/RSUD-DAYA/001/{$year}", $first->nomor_surat);
        $this->assertSame("SKSM/RSUD-DAYA/002/{$year}", $second->nomor_surat);
        $this->assertNotSame($first->nomor_surat, $second->nomor_surat);
    }

    public function test_verification_uuid_is_unique_and_not_the_row_id(): void
    {
        $first = $this->service->issue($this->eligiblePeserta('Hana', 'no')->id, $this->signatory->id);
        $second = $this->service->issue($this->eligiblePeserta('Indra', 'no')->id, $this->signatory->id);

        $this->assertTrue(Str::isUuid($first->uuid));
        $this->assertNotSame($first->uuid, $second->uuid);
        $this->assertNotSame($first->id, $first->uuid);
    }

    public function test_peserta_cannot_have_duplicate_active_letter(): void
    {
        $peserta = $this->eligiblePeserta('Joko', 'no');
        $surat = $this->service->issue($peserta->id, $this->signatory->id);

        $this->assertValidationError(fn () => $this->service->issue($peserta->id, $this->signatory->id), 'surat', 'sudah memiliki Surat Keterangan Selesai Magang yang aktif');
        $this->assertSame(1, MagangSuratSelesai::query()->where('magang_peserta_id', $peserta->id)->count());

        $this->expectException(QueryException::class);
        MagangSuratSelesai::query()->create([
            'uuid' => (string) Str::uuid(),
            'magang_peserta_id' => $peserta->id,
            'active_key' => $surat->active_key,
            'jenis_surat' => LetterType::MagangCompletion->value,
            'status' => MagangSuratSelesaiStatus::Draft->value,
        ]);
    }

    public function test_signatory_snapshot_is_saved(): void
    {
        $surat = $this->service->issue($this->eligiblePeserta('Kiki', 'no')->id, $this->signatory->id);

        $this->signatory->update(['name' => 'Pejabat Baru', 'position' => 'Plt. Direktur']);
        $surat->refresh();

        $this->assertSame('dr. Direktur Daya', $surat->penandatangan_snapshot['name']);
        $this->assertSame('197001011990031001', $surat->penandatangan_snapshot['nip']);
        $this->assertSame('Direktur RSUD Daya', $surat->signatoryPosition());
        $this->assertSame('dr. Direktur Daya', $surat->signatoryName());
    }

    public function test_template_version_is_saved(): void
    {
        $surat = $this->service->issue($this->eligiblePeserta('Lina', 'no')->id, $this->signatory->id);

        $this->template->update(['version' => '3.0', 'body' => '<p>Template baru</p>']);
        $surat->refresh();

        $this->assertSame($this->template->id, $surat->template_id);
        $this->assertSame('2.1', $surat->template_version);
        $this->assertSame('Surat Keterangan Selesai Magang', $surat->template_name);
        $this->assertStringNotContainsString('Template baru', $surat->body_html);
    }

    public function test_qr_points_to_public_verification_url(): void
    {
        $surat = $this->service->issue($this->eligiblePeserta('Mira', 'no')->id, $this->signatory->id);

        $this->assertSame(route('letters.verify', $surat->uuid), $surat->verification_url);
        $this->assertStringContainsString('/verifikasi-surat/'.$surat->uuid, $surat->verification_url);
        $this->assertSame($surat->verification_url, $surat->snapshot('verification_url'));
        $this->assertTrue(Storage::disk('local')->exists($surat->qr_path));
    }

    public function test_public_verification_finds_letter_without_login(): void
    {
        $surat = $this->service->issue($this->eligiblePeserta('Nina', 'no')->id, $this->signatory->id);
        auth()->logout();

        $this->get(route('letters.verify', $surat->uuid))
            ->assertOk()
            ->assertSee('VERIFIKASI SURAT')
            ->assertSee('✓ SURAT VALID')
            ->assertSee($surat->nomor_surat)
            ->assertSee('Nina')
            ->assertSee('Universitas Hasanuddin')
            ->assertSee('dr. Direktur Daya')
            ->assertSee('Dokumen ini diterbitkan secara resmi melalui sistem DIKLAT RSUD Daya Kota Makassar.');

        $this->assertSame(1, $surat->fresh()->verification_count);
        $this->assertTrue(MagangSuratSelesaiHistory::query()->where('surat_id', $surat->id)->where('event', MagangSuratSelesaiEvent::Verified->value)->exists());
    }

    public function test_unknown_uuid_shows_not_found_page(): void
    {
        auth()->logout();

        $this->get(route('letters.verify', (string) Str::uuid()))
            ->assertOk()
            ->assertSee('SURAT TIDAK DITEMUKAN')
            ->assertSee('Surat yang Anda verifikasi tidak ditemukan dalam sistem.');
    }

    public function test_user_without_permission_cannot_issue(): void
    {
        $peserta = $this->eligiblePeserta('Oki', 'no');
        $direktur = $this->userWithRole('Direktur');

        $this->assertTrue($direktur->hasEffectivePermission('magang_surat_selesai.view'));
        $this->assertFalse($direktur->can('issue', MagangSuratSelesai::class));

        Livewire::actingAs($direktur)
            ->test(Show::class, ['peserta' => $peserta->id])
            ->assertSee('Checklist Kelayakan')
            ->set('penandatangan_id', $this->signatory->id)
            ->call('issue')
            ->assertForbidden();

        $this->assertSame(0, MagangSuratSelesai::query()->count());

        $this->actingAs($this->userWithRole('Verifikator Berkas'))
            ->get(route('magang.surat-selesai.index'))
            ->assertForbidden();
    }

    public function test_reissue_keeps_old_letter(): void
    {
        $peserta = $this->eligiblePeserta('Putri', 'no');
        $old = $this->service->issue($peserta->id, $this->signatory->id);

        $this->assertValidationError(fn () => $this->service->reissue($old->uuid, $this->signatory->id, '  '), 'reason', 'Alasan penerbitan ulang wajib diisi');

        $new = $this->service->reissue($old->uuid, $this->signatory->id, 'Koreksi penulisan nama institusi.');
        $old->refresh();

        $this->assertSame(MagangSuratSelesaiStatus::Cancelled, $old->status);
        $this->assertNull($old->active_key);
        $this->assertSame($new->id, $old->replaced_by_id);
        $this->assertStringContainsString('Koreksi penulisan nama institusi.', $old->cancel_reason);
        $this->assertTrue(Storage::disk('local')->exists($old->file_path));

        $this->assertSame(MagangSuratSelesaiStatus::Issued, $new->status);
        $this->assertSame($old->id, $new->replaces_id);
        $this->assertSame(2, $new->version);
        $this->assertSame('Koreksi penulisan nama institusi.', $new->reissue_reason);
        $this->assertNotSame($old->nomor_surat, $new->nomor_surat);
        $this->assertNotSame($old->uuid, $new->uuid);
        $this->assertSame(2, MagangSuratSelesai::query()->where('magang_peserta_id', $peserta->id)->count());
        $this->assertSame(2, MagangSuratSelesaiHistory::query()->where('event', MagangSuratSelesaiEvent::Reissued->value)->count());

        auth()->logout();
        $this->get(route('letters.verify', $old->uuid))->assertOk()->assertSee('SURAT TIDAK BERLAKU')->assertSee($new->nomor_surat);
    }

    public function test_cancel_requires_reason(): void
    {
        $peserta = $this->eligiblePeserta('Rina', 'no');
        $surat = $this->service->issue($peserta->id, $this->signatory->id);

        $this->assertValidationError(fn () => $this->service->cancel($surat->uuid, ''), 'reason', 'Alasan pembatalan wajib diisi');

        Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openCancel', $surat->uuid)
            ->set('reason', '')
            ->call('cancel')
            ->assertHasErrors(['reason' => 'required']);

        $this->assertSame(MagangSuratSelesaiStatus::Issued, $surat->fresh()->status);

        Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openCancel', $surat->uuid)
            ->set('reason', 'Peserta mengundurkan diri dari program.')
            ->call('cancel')
            ->assertHasNoErrors();

        $surat->refresh();
        $this->assertSame(MagangSuratSelesaiStatus::Cancelled, $surat->status);
        $this->assertNull($surat->active_key);
        $this->assertSame('Peserta mengundurkan diri dari program.', $surat->cancel_reason);
        $this->assertSame($this->admin->id, $surat->cancelled_by);
    }

    public function test_download_serves_archived_pdf_to_authorized_users_only(): void
    {
        $peserta = $this->eligiblePeserta('Sari', 'no');
        $surat = $this->service->issue($peserta->id, $this->signatory->id);

        $this->get(route('magang.surat-selesai.download', $surat))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, $surat->fresh()->download_count);

        $this->actingAs($this->userWithRole('Verifikator Berkas'))
            ->get(route('magang.surat-selesai.download', $surat))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('magang.surat-selesai.download', $surat))->assertRedirect(route('login'));
    }

    protected function eligiblePeserta(string $name, ?string $seminar): MagangPeserta
    {
        $peserta = $this->peserta($name);
        $peserta->forceFill([
            'status' => 'verified',
            'orientation_status' => 'completed',
            'birth_place' => 'Makassar',
            'birth_date' => '2003-01-01',
        ])->save();

        MagangTagihan::query()->create([
            'peserta_id' => $peserta->id,
            'invoice_number' => 'INV-MAG-'.Str::upper(Str::random(8)),
            'tariff_name' => 'Tarif Magang',
            'master_amount' => 500000,
            'amount' => 500000,
            'status' => 'paid',
            'issued_at' => now()->subDays(70),
        ]);

        $placements = [[-70, -41, 1], [-30, -1, 2]];

        foreach ($placements as [$start, $end, $period]) {
            $penempatan = MagangPenempatan::query()->create([
                'peserta_id' => $peserta->id,
                'period_number' => $period,
                'start_date' => Carbon::today()->addDays($start)->toDateString(),
                'end_date' => Carbon::today()->addDays($end)->toDateString(),
                'ruangan_id' => $this->room->id,
                'ci_id' => $this->ci->id,
                'status' => 'scheduled',
            ]);

            MagangLembarPemantauan::query()->create([
                'penempatan_id' => $penempatan->id,
                'peserta_id' => $peserta->id,
                'status' => 'completed',
                'aspects' => [],
                'completed_at' => now(),
            ]);
        }

        MagangPenilaianAkhir::query()->create([
            'peserta_id' => $peserta->id,
            'status' => MagangPenilaianAkhirStatus::Completed->value,
            'method' => 'yes_no',
            'final_score' => 85,
            'predikat_code' => 'A',
            'predikat_name' => 'A',
            'final_notes' => 'Peserta disiplin.',
            'finalized_at' => now(),
            'finalized_by' => $this->admin->id,
        ]);

        if ($seminar !== null) {
            MagangSeminarPengajuan::query()->create([
                'peserta_id' => $peserta->id,
                'is_current' => true,
                'option' => $seminar === 'no' ? MagangSeminarPengajuan::OPTION_NO : MagangSeminarPengajuan::OPTION_YES,
                'status' => $seminar === 'no' ? MagangSeminarStatus::NotParticipating->value : $seminar,
                'chosen_at' => now(),
            ]);
        }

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
                'letter_date' => now()->subDays(80)->toDateString(),
                'received_date' => now()->subDays(79)->toDateString(),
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
