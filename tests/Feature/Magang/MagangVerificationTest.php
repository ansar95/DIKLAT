<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\DTOs\Magang\MagangVerificationDecisionData;
use App\Livewire\Magang\Peserta\Revision;
use App\Livewire\Magang\SuratMasuk\Form;
use App\Livewire\Magang\Verifikasi\Index;
use App\Livewire\Magang\Verifikasi\Show;
use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\EmailTemplate;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Magang\MagangVerificationService;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\RequirementCategory;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MagangVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected Campus $campus;

    protected StudyProgram $program;

    protected EducationLevel $level;

    protected ServiceRequirement $pengantar;

    protected ServiceRequirement $ktm;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->campus = Campus::factory()->create(['name' => 'Universitas Hasanuddin', 'is_active' => true]);
        $this->program = StudyProgram::factory()->create(['campus_id' => $this->campus->id, 'name' => 'Keperawatan', 'is_active' => true]);
        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->pengantar = ServiceRequirement::query()->internship()->where('code', 'SURAT_PENGANTAR_KAMPUS')->firstOrFail();
        $this->ktm = ServiceRequirement::query()->create([
            'service_id' => null,
            'code' => 'KTM',
            'name' => 'Kartu Tanda Mahasiswa',
            'category' => RequirementCategory::Internship->value,
            'is_required' => true,
            'allowed_mimes' => 'pdf,jpg,jpeg,png',
            'max_size_kb' => 2048,
            'is_active' => true,
            'sort_order' => 2,
        ]);
    }

    public function test_seeder_creates_permissions_roles_and_email_templates(): void
    {
        foreach (['MAGANG_VERIFICATION_RECEIVED', 'MAGANG_REVISION_REQUIRED', 'MAGANG_REJECTED', 'MAGANG_VERIFICATION_APPROVED'] as $code) {
            $this->assertTrue(EmailTemplate::query()->where('code', $code)->where('is_active', true)->exists(), $code);
        }

        $verifikator = User::factory()->create(['is_active' => true]);
        $verifikator->syncRoles(['Verifikator Berkas']);

        foreach (['view', 'verify', 'approve', 'request_revision', 'reject'] as $ability) {
            $this->assertTrue($verifikator->hasEffectivePermission("magang_verification.{$ability}"), $ability);
        }

        $this->seed(MagangSeeder::class);
        $this->assertSame(1, EmailTemplate::query()->where('code', 'MAGANG_REJECTED')->count());
    }

    public function test_registration_records_history_and_sends_received_email(): void
    {
        $peserta = $this->register('Ahmad');

        $events = $peserta->histories()->pluck('event')->map(fn ($event) => $event->value)->all();
        $this->assertSame(['created', 'document_uploaded', 'document_uploaded'], $events);
        $this->assertSame(MagangDataStatus::Pending, $peserta->data_status);
        $this->assertNotNull($peserta->submitted_at);
        $this->assertTrue($peserta->dokumenAktif->every(fn ($doc) => $doc->status === MagangDokumenStatus::Pending));

        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => $mail->hasTo('ahmad@example.com')
            && str_contains($mail->emailSubject, 'Diterima untuk Verifikasi')
            && str_contains($mail->emailBody, $peserta->registration_number));
    }

    public function test_index_lists_with_tabs_search_and_filters(): void
    {
        $ahmad = $this->register('Ahmad');
        $budi = $this->register('Budi');
        $budi->update(['status' => MagangPesertaStatus::Rejected->value]);

        $this->get(route('magang.verifikasi.index'))
            ->assertOk()
            ->assertSee('Verifikasi Pendaftaran')
            ->assertSee($ahmad->registration_number);

        Livewire::test(Index::class)
            ->call('setStatus', MagangPesertaStatus::Rejected->value)
            ->assertSee('Budi')
            ->assertDontSee('Ahmad')
            ->call('setStatus', '')
            ->set('search', 'Ahmad')
            ->assertSee('Ahmad')
            ->assertDontSee('Budi')
            ->set('search', 'Hasanuddin')
            ->assertSee('Ahmad')
            ->assertSee('Budi')
            ->set('search', '')
            ->set('date_from', now()->addDay()->toDateString())
            ->assertDontSee('Ahmad')
            ->call('resetFilters')
            ->assertSee('Ahmad');
    }

    public function test_approve_is_blocked_until_data_and_all_documents_are_approved(): void
    {
        $peserta = $this->register('Ahmad');
        $service = app(MagangVerificationService::class);

        $reasons = $service->readiness($service->find($peserta->id));
        $this->assertContains('Data peserta belum diverifikasi.', $reasons);
        $this->assertContains('Surat Pengantar Kampus belum diverifikasi.', $reasons);

        $component = Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->assertSee('Belum dapat disetujui:')
            ->assertSee('Surat Pengantar Kampus belum diverifikasi.');

        try {
            $service->approve($peserta->id);
            $this->fail('Approve should be rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Belum dapat disetujui', $e->errors()['decision'][0]);
        }

        $component->call('openDataDecision', MagangDataStatus::Approved->value)
            ->call('submitItemDecision')
            ->assertHasNoErrors();

        foreach ($peserta->dokumenAktif as $doc) {
            $component->call('openDocumentDecision', $doc->id, MagangDokumenStatus::Approved->value)
                ->call('submitItemDecision')
                ->assertHasNoErrors();
        }

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->status, 'Semua disetujui tetap menunggu keputusan akhir.');

        $component->assertSee('Siap disetujui')
            ->call('openDecision', 'approve')
            ->set('decisionNotes', 'Silakan menunggu jadwal orientasi.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::Verified, $peserta->status);
        $this->assertNotNull($peserta->verified_at);
        $this->assertTrue($peserta->histories()->where('event', MagangHistoryEvent::Approved->value)->exists());

        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Lolos Verifikasi'));

        $this->expectException(ValidationException::class);
        $service->verifyData($peserta->id, MagangVerificationDecisionData::fromArray(['status' => 'revision_required', 'notes' => 'x']));
    }

    public function test_notes_are_required_for_revision_and_rejection(): void
    {
        $peserta = $this->register('Ahmad');
        $doc = $peserta->dokumenAktif->first();

        Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDocumentDecision', $doc->id, MagangDokumenStatus::RevisionRequired->value)
            ->call('submitItemDecision')
            ->assertHasErrors(['notes'])
            ->call('openDocumentDecision', $doc->id, MagangDokumenStatus::Rejected->value)
            ->call('submitItemDecision')
            ->assertHasErrors(['notes'])
            ->call('openDataDecision', MagangDataStatus::RevisionRequired->value)
            ->call('submitItemDecision')
            ->assertHasErrors(['notes'])
            ->call('openDecision', 'reject')
            ->call('submitDecision')
            ->assertHasErrors(['notes']);

        $this->assertSame(MagangDokumenStatus::Pending, $doc->fresh()->status);
        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->fresh()->status);
    }

    public function test_revision_flow_reuploads_only_flagged_documents_with_versioning(): void
    {
        $peserta = $this->register('Ahmad');
        $pengantarDoc = $this->currentDoc($peserta, $this->pengantar);
        $ktmDoc = $this->currentDoc($peserta, $this->ktm);

        $show = Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDataDecision', MagangDataStatus::Approved->value)->call('submitItemDecision')
            ->call('openDocumentDecision', $ktmDoc->id, MagangDokumenStatus::Approved->value)->call('submitItemDecision');

        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->fresh()->status);

        $show->call('openDocumentDecision', $pengantarDoc->id, MagangDokumenStatus::RevisionRequired->value)
            ->set('itemNotes', 'Surat belum ditandatangani dekan.')
            ->call('submitItemDecision')
            ->assertHasNoErrors();

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::RevisionRequired, $peserta->status, 'Otomatis Perlu Revisi setelah semua item diputuskan.');
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Perbaikan Pendaftaran')
            && str_contains($mail->emailBody, 'Surat belum ditandatangani dekan.'));

        $this->get(route('magang.peserta.revision', $peserta))
            ->assertOk()
            ->assertSee('Data/Dokumen Anda memerlukan perbaikan.')
            ->assertSee('Surat belum ditandatangani dekan.')
            ->assertSee('✓ Disetujui');

        $revision = Livewire::test(Revision::class, ['peserta' => $peserta->id]);

        $revision->set("documents.{$this->ktm->id}", UploadedFile::fake()->create('ktm-baru.pdf', 40, 'application/pdf'))
            ->assertHasErrors(["documents.{$this->ktm->id}"]);

        $revision->call('submit')->assertHasErrors(["documents.{$this->pengantar->id}"]);
        $this->assertSame(MagangPesertaStatus::RevisionRequired, $peserta->fresh()->status);

        $revision->set("documents.{$this->pengantar->id}", UploadedFile::fake()->create('pengantar-v2.pdf', 60, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('magang.peserta.show', $peserta->id));

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->status);

        $versions = MagangDokumenPeserta::query()->where('peserta_id', $peserta->id)
            ->where('service_requirement_id', $this->pengantar->id)->orderBy('version')->get();
        $this->assertCount(2, $versions);
        $this->assertFalse($versions[0]->is_current);
        $this->assertSame(MagangDokumenStatus::RevisionRequired, $versions[0]->status);
        Storage::disk('local')->assertExists($versions[0]->file_path);
        $this->assertTrue($versions[1]->is_current);
        $this->assertSame(MagangDokumenStatus::Pending, $versions[1]->status);
        $this->assertSame(2, $versions[1]->version);

        $this->assertSame(MagangDokumenStatus::Approved, $ktmDoc->fresh()->status);
        $this->assertTrue($ktmDoc->fresh()->is_current, 'Dokumen yang disetujui tidak diminta ulang.');

        $this->assertTrue($peserta->histories()->where('event', MagangHistoryEvent::Resubmitted->value)->exists());

        $show = Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDocumentDecision', $versions[1]->id, MagangDokumenStatus::Approved->value)
            ->call('submitItemDecision')
            ->call('openDecision', 'approve')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame(MagangPesertaStatus::Verified, $peserta->fresh()->status);

        $history = $peserta->histories()->where('event', MagangHistoryEvent::DocumentVerified->value)->count();
        $this->assertSame(3, $history, 'Histori verifikasi lama tetap tersimpan.');

        $this->get(route('magang.verifikasi.show', $peserta))
            ->assertOk()
            ->assertSee('Histori Verifikasi')
            ->assertSee('Perbaikan dikirim')
            ->assertSee('Lolos verifikasi');
    }

    public function test_data_revision_allows_editing_only_participant_data(): void
    {
        $peserta = $this->register('Ahmad');

        $show = Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDataDecision', MagangDataStatus::RevisionRequired->value)
            ->set('itemNotes', 'NIM tidak sesuai KTM.')
            ->call('submitItemDecision')
            ->assertHasNoErrors();

        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->fresh()->status);

        $show->call('openDecision', 'revision')
            ->set('decisionNotes', 'Mohon diperbaiki segera.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::RevisionRequired, $peserta->status);
        $this->assertSame(MagangDataStatus::RevisionRequired, $peserta->data_status);

        Livewire::test(Revision::class, ['peserta' => $peserta->id])
            ->assertSee('NIM tidak sesuai KTM.')
            ->set("documents.{$this->pengantar->id}", UploadedFile::fake()->create('lain.pdf', 40, 'application/pdf'))
            ->assertHasErrors(["documents.{$this->pengantar->id}"])
            ->set('form.nim', 'C051221999')
            ->call('submit')
            ->assertHasNoErrors();

        $peserta->refresh();
        $this->assertSame('C051221999', $peserta->nim);
        $this->assertSame(MagangDataStatus::Pending, $peserta->data_status);
        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->status);
        $this->assertSame(2, $peserta->dokumen()->count(), 'Tidak ada dokumen baru.');
    }

    public function test_reject_requires_reason_and_locks_further_verification(): void
    {
        $peserta = $this->register('Ahmad');

        Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDecision', 'reject')
            ->set('decisionNotes', 'Kuota magang periode ini penuh.')
            ->call('submitDecision')
            ->assertHasNoErrors()
            ->assertSee('Pendaftaran ditolak')
            ->assertDontSee('Tolak Pendaftaran');

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::Rejected, $peserta->status);
        $this->assertSame('Kuota magang periode ini penuh.', $peserta->verification_notes);
        Mail::assertQueued(TemplatedApplicationMail::class, fn ($mail) => str_contains($mail->emailSubject, 'Ditolak')
            && str_contains($mail->emailBody, 'Kuota magang periode ini penuh.'));

        $this->expectException(ValidationException::class);
        app(MagangVerificationService::class)->verifyDocument(
            $peserta->dokumenAktif->first()->id,
            MagangVerificationDecisionData::fromArray(['status' => 'approved']),
        );
    }

    public function test_rejected_document_rejects_registration_once_everything_is_decided(): void
    {
        $peserta = $this->register('Ahmad');
        $service = app(MagangVerificationService::class);

        $service->verifyDocument($this->currentDoc($peserta, $this->pengantar)->id, MagangVerificationDecisionData::fromArray([
            'status' => 'rejected', 'notes' => 'Surat palsu.',
        ]));
        $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->fresh()->status);

        try {
            $service->requestRevision($peserta->id);
            $this->fail('Revision should be blocked when a document is rejected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('ditolak', $e->errors()['decision'][0]);
        }

        $service->verifyData($peserta->id, MagangVerificationDecisionData::fromArray(['status' => 'approved']));
        $service->verifyDocument($this->currentDoc($peserta, $this->ktm)->id, MagangVerificationDecisionData::fromArray(['status' => 'approved']));

        $peserta->refresh();
        $this->assertSame(MagangPesertaStatus::Rejected, $peserta->status);
        $this->assertStringContainsString('Surat palsu.', (string) $peserta->verification_notes);
    }

    public function test_surat_masuk_shows_participant_summary_and_locks_processed_participants(): void
    {
        $surat = $this->registerMany(['Ahmad', 'Budi', 'Citra']);
        [$ahmad, $budi] = $surat->peserta->sortBy('full_name')->values()->all();
        $ahmad->update(['status' => MagangPesertaStatus::Verified->value]);
        $budi->update(['status' => MagangPesertaStatus::RevisionRequired->value]);

        $this->get(route('magang.surat-masuk.show', $surat))
            ->assertOk()
            ->assertSee('3 Peserta')
            ->assertSee('1 Lolos')
            ->assertSee('1 Perlu Revisi')
            ->assertSee('1 Menunggu');

        $this->get(route('magang.surat-masuk.index'))->assertSee('1 Lolos');

        $form = Livewire::test(Form::class, ['suratMasuk' => $surat->id]);
        $ahmadIndex = collect($form->get('participants'))->search(fn ($row) => $row['id'] === $ahmad->id);
        $this->assertTrue($form->get('participants')[$ahmadIndex]['locked']);

        $form->set("participants.{$ahmadIndex}.full_name", 'Nama Diubah')
            ->call('removeParticipant', $ahmadIndex)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Ahmad', $ahmad->fresh()->full_name, 'Data peserta yang sudah diproses tidak berubah.');
        $this->assertSame(3, $surat->peserta()->count());
        $this->assertSame(MagangPesertaStatus::Verified, $ahmad->fresh()->status);
    }

    public function test_permissions_for_view_only_and_unauthorized_roles(): void
    {
        $peserta = $this->register('Ahmad');

        $direktur = User::factory()->create(['is_active' => true]);
        $direktur->syncRoles(['Direktur']);
        $this->actingAs($direktur);

        $this->get(route('magang.verifikasi.index'))->assertOk();
        $this->get(route('magang.verifikasi.show', $peserta))->assertOk()->assertDontSee('Setujui Pendaftaran');

        Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDataDecision', MagangDataStatus::Approved->value)
            ->assertForbidden();

        Livewire::test(Show::class, ['peserta' => $peserta->id])
            ->call('openDecision', 'reject')
            ->assertForbidden();

        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->syncRoles(['Pemohon']);
        $this->actingAs($pemohon);

        $this->get(route('magang.verifikasi.index'))->assertForbidden();
        $this->get(route('magang.verifikasi.show', $peserta))->assertForbidden();
        $this->get(route('magang.peserta.revision', $peserta))->assertForbidden();
    }

    protected function register(string $name): MagangPeserta
    {
        return $this->registerMany([$name])->peserta->first();
    }

    /**
     * @param  list<string>  $names
     */
    protected function registerMany(array $names): MagangSuratMasuk
    {
        $participants = array_map(fn (string $name) => [
            'data' => MagangPesertaData::fromArray([
                'full_name' => $name,
                'nim' => 'C0512210'.strlen($name),
                'gender' => 'male',
                'email' => strtolower($name).'@example.com',
                'education_level_id' => $this->level->id,
                'study_program_id' => $this->program->id,
            ]),
            'documents' => [
                $this->pengantar->id => UploadedFile::fake()->create('pengantar.pdf', 50, 'application/pdf'),
                $this->ktm->id => UploadedFile::fake()->create('ktm.pdf', 30, 'application/pdf'),
            ],
        ], $names);

        $surat = app(MagangSuratMasukService::class)->save(
            null,
            MagangSuratMasukData::fromArray([
                'letter_number' => '123/UNHAS/IX/2026',
                'letter_date' => now()->subDays(3)->toDateString(),
                'received_date' => now()->subDay()->toDateString(),
                'campus_id' => $this->campus->id,
                'subject' => 'Permohonan Praktik Kerja Lapangan',
            ]),
            UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            $participants,
        );

        return $surat->load('peserta.dokumenAktif');
    }

    protected function currentDoc(MagangPeserta $peserta, ServiceRequirement $requirement): MagangDokumenPeserta
    {
        return MagangDokumenPeserta::query()
            ->where('peserta_id', $peserta->id)
            ->where('service_requirement_id', $requirement->id)
            ->where('is_current', true)
            ->firstOrFail();
    }
}
