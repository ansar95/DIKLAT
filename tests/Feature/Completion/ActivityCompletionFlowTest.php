<?php

namespace Tests\Feature\Completion;

use App\Livewire\Completion\ConfirmForm;
use App\Livewire\Completion\Show as CompletionShow;
use App\Mail\TemplatedApplicationMail;
use App\Models\ActivityCompletion;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\IssuedLetter;
use App\Models\Master\EmailTemplate;
use App\Models\Master\HospitalUnit;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\Signatory;
use App\Models\User;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\CompletionStatus;
use App\Support\Enums\IssuedLetterStatus;
use App\Support\Enums\LetterType;
use App\Support\Enums\RequirementCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityCompletionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $pemohon;

    protected User $admin;

    protected Application $application;

    protected ServiceRequirement $requiredDoc;

    protected ServiceRequirement $optionalDoc;

    protected ServiceRequirement $applicationDoc;

    protected HospitalUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');

        $this->admin = User::query()->where('username', 'superadmin')->firstOrFail();

        foreach (['COMPLETION_SUBMITTED', 'COMPLETION_REVISION_REQUIRED', 'COMPLETION_APPROVED', 'COMPLETION_REJECTED', 'COMPLETION_LETTER_ISSUED'] as $code) {
            EmailTemplate::query()->updateOrCreate(['code' => $code], [
                'name' => $code,
                'subject' => $code.' {{nomor_pengajuan}}',
                'body' => '<p>{{nama_pemohon}} {{catatan_revisi}} {{catatan_penolakan}} {{tautan_konfirmasi}}</p>',
                'is_active' => true,
            ]);
        }

        $this->pemohon = User::factory()->create(['is_active' => true]);
        $this->pemohon->syncRoles(['Pemohon']);
        $applicant = Applicant::factory()->create(['user_id' => $this->pemohon->id, 'full_name' => 'Pemohon Selesai']);

        $service = Service::factory()->create(['code' => 'PEN', 'name' => 'Penelitian']);
        $this->unit = HospitalUnit::factory()->create(['name' => 'Instalasi Gawat Darurat', 'is_active' => true]);

        $this->applicationDoc = ServiceRequirement::factory()->required()->create([
            'service_id' => $service->id,
            'code' => 'PROPOSAL',
            'name' => 'Proposal Pengajuan',
        ]);
        $this->requiredDoc = ServiceRequirement::factory()->required()->create([
            'service_id' => $service->id,
            'code' => 'PASCA_LAPORAN',
            'name' => 'Laporan Hasil Penelitian',
            'category' => RequirementCategory::PostActivity->value,
            'allowed_mimes' => 'pdf',
            'sort_order' => 1,
        ]);
        $this->optionalDoc = ServiceRequirement::factory()->optional()->create([
            'service_id' => $service->id,
            'code' => 'PASCA_PENDUKUNG',
            'name' => 'Dokumen Pendukung Pasca',
            'category' => RequirementCategory::PostActivity->value,
            'allowed_mimes' => 'pdf,jpg,jpeg,png',
            'sort_order' => 2,
        ]);

        LetterTemplate::factory()->create([
            'service_id' => null,
            'letter_type' => LetterType::Completion->value,
            'name' => 'Surat Keterangan Selesai Umum',
            'body' => '<p>{{judul_surat}} {{nomor_surat}} {{nama_pemohon}} {{nomor_surat_izin}} {{tanggal_pelaksanaan}}</p>',
            'is_active' => true,
        ]);
        Signatory::factory()->create([
            'name' => 'Dr. Penandatangan',
            'position' => 'Direktur',
            'is_active' => true,
            'valid_from' => now()->subYear()->toDateString(),
            'valid_until' => now()->addYear()->toDateString(),
            'signature_path' => null,
        ]);

        $this->application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'status' => ApplicationStatus::AwaitingCompletionConfirmation,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0777',
            'title' => 'Studi Mutu Pelayanan',
            'submitted_at' => now()->subMonths(2),
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
        $this->application->hospitalUnits()->sync([$this->unit->id]);

        IssuedLetter::query()->create([
            'application_id' => $this->application->id,
            'letter_type' => LetterType::Permit->value,
            'letter_number' => 'DIKLAT/SRT/PEN/'.now()->year.'/0777',
            'verification_uuid' => (string) str()->uuid(),
            'body_html' => '<p>Surat izin</p>',
            'pdf_path' => 'letters/'.$this->application->id.'/izin.pdf',
            'status' => IssuedLetterStatus::Valid->value,
            'issued_at' => now()->subMonth(),
            'issued_by' => $this->admin->id,
        ]);
    }

    protected function fillValidForm(Testable $component): Testable
    {
        return $component
            ->set('start_date', now()->subDays(20)->toDateString())
            ->set('end_date', now()->subDays(2)->toDateString())
            ->set('activity_title', 'Studi Mutu Pelayanan')
            ->set('hospital_unit_ids', [$this->unit->id])
            ->set('implementation_notes', 'Penelitian berjalan lancar sesuai jadwal.');
    }

    protected function submitAsPemohon(): ActivityCompletion
    {
        $this->actingAs($this->pemohon);

        $this->fillValidForm(Livewire::test(ConfirmForm::class, ['application' => $this->application->id]))
            ->set('uploads.'.$this->requiredDoc->id, UploadedFile::fake()->create('laporan.pdf', 200, 'application/pdf'))
            ->set('statement_agreed', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('completion.mine'));

        return $this->application->fresh()->activityCompletion;
    }

    public function test_pemohon_sees_activity_with_confirm_button(): void
    {
        $this->actingAs($this->pemohon)
            ->get(route('completion.mine'))
            ->assertOk()
            ->assertSee($this->application->registration_number)
            ->assertSee('Konfirmasi Selesai Kegiatan');
    }

    public function test_form_only_lists_post_activity_requirements(): void
    {
        $this->actingAs($this->pemohon)
            ->get(route('completion.confirm', $this->application))
            ->assertOk()
            ->assertSee('Laporan Hasil Penelitian')
            ->assertSee('Dokumen Pendukung Pasca')
            ->assertDontSee('Proposal Pengajuan')
            ->assertSee(ConfirmForm::STATEMENT);
    }

    public function test_dates_default_to_permit_period_capped_at_today(): void
    {
        $this->actingAs($this->pemohon);

        Livewire::test(ConfirmForm::class, ['application' => $this->application->id])
            ->assertSet('start_date', $this->application->start_date->toDateString())
            ->assertSet('end_date', $this->application->end_date->toDateString());

        $this->application->update(['end_date' => now()->addMonth()->toDateString()]);

        Livewire::test(ConfirmForm::class, ['application' => $this->application->id])
            ->assertSet('end_date', today()->toDateString());
    }

    public function test_submit_requires_statement_and_required_documents(): void
    {
        $this->actingAs($this->pemohon);

        $this->fillValidForm(Livewire::test(ConfirmForm::class, ['application' => $this->application->id]))
            ->call('submit')
            ->assertHasErrors(['statement_agreed']);

        $this->fillValidForm(Livewire::test(ConfirmForm::class, ['application' => $this->application->id]))
            ->set('statement_agreed', true)
            ->call('submit')
            ->assertHasErrors(['uploads.'.$this->requiredDoc->id]);

        $this->assertSame(ApplicationStatus::AwaitingCompletionConfirmation, $this->application->fresh()->status);
    }

    public function test_dates_cannot_exceed_today(): void
    {
        $this->actingAs($this->pemohon);

        $this->fillValidForm(Livewire::test(ConfirmForm::class, ['application' => $this->application->id]))
            ->set('end_date', now()->addDay()->toDateString())
            ->set('statement_agreed', true)
            ->call('submit')
            ->assertHasErrors(['end_date']);
    }

    public function test_draft_can_be_saved_without_documents(): void
    {
        $this->actingAs($this->pemohon);

        $this->fillValidForm(Livewire::test(ConfirmForm::class, ['application' => $this->application->id]))
            ->call('saveDraft')
            ->assertHasNoErrors();

        $completion = $this->application->fresh()->activityCompletion;
        $this->assertSame(CompletionStatus::Draft, $completion->status);
        $this->assertSame(ApplicationStatus::AwaitingCompletionConfirmation, $this->application->fresh()->status);
    }

    public function test_submit_moves_application_to_verification_and_locks_editing(): void
    {
        $completion = $this->submitAsPemohon();

        $this->assertSame(CompletionStatus::AwaitingVerification, $completion->status);
        $this->assertSame(1, $completion->version);
        $this->assertTrue($completion->statement_agreed);
        $this->assertSame(ApplicationStatus::AwaitingCompletionVerification, $this->application->fresh()->status);
        $this->assertSame(1, $completion->versions()->count());
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $this->application->id,
            'type' => 'completion_submitted',
        ]);
        Mail::assertQueued(TemplatedApplicationMail::class);

        $this->assertFalse($this->pemohon->can('submit', [ActivityCompletion::class, $this->application->fresh()]));

        Livewire::test(ConfirmForm::class, ['application' => $this->application->id])
            ->set('implementation_notes', 'Diubah saat verifikasi')
            ->call('submit');

        $this->assertSame('Penelitian berjalan lancar sesuai jadwal.', $completion->fresh()->implementation_notes);
    }

    public function test_approval_blocked_until_required_documents_are_approved(): void
    {
        $this->submitAsPemohon();
        $this->actingAs($this->admin);

        Livewire::test(CompletionShow::class, ['application' => $this->application->id])
            ->call('openDecision', 'approve')
            ->call('submitDecision');

        $this->assertSame(ApplicationStatus::AwaitingCompletionVerification, $this->application->fresh()->status);
        $this->assertNull($this->application->fresh()->completionLetter);
    }

    public function test_revision_then_resubmit_then_approve_issues_completion_letter(): void
    {
        $completion = $this->submitAsPemohon();
        $document = $completion->currentDocuments()->firstOrFail();

        $this->actingAs($this->admin);

        Livewire::test(CompletionShow::class, ['application' => $this->application->id])
            ->call('openNoteDrawer', $document->id, 'revision_required')
            ->set('noteText', 'Laporan belum ditandatangani pembimbing.')
            ->call('submitVerification')
            ->call('openDecision', 'revision')
            ->call('submitDecision')
            ->assertHasErrors(['notes']);

        Livewire::test(CompletionShow::class, ['application' => $this->application->id])
            ->call('openDecision', 'revision')
            ->set('decisionNotes', 'Mohon perbaiki laporan.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame(ApplicationStatus::CompletionRevisionRequired, $this->application->fresh()->status);
        $this->assertSame(CompletionStatus::RevisionRequired, $completion->fresh()->status);

        $this->actingAs($this->pemohon);

        Livewire::test(ConfirmForm::class, ['application' => $this->application->id])
            ->set('implementation_notes', 'Tidak boleh berubah')
            ->set('uploads.'.$this->requiredDoc->id, UploadedFile::fake()->create('laporan-revisi.pdf', 220, 'application/pdf'))
            ->set('statement_agreed', true)
            ->call('submit')
            ->assertHasNoErrors();

        $completion = $completion->fresh();
        $this->assertSame(CompletionStatus::AwaitingVerification, $completion->status);
        $this->assertSame(2, $completion->version);
        $this->assertSame('Penelitian berjalan lancar sesuai jadwal.', $completion->implementation_notes);
        $this->assertSame(2, $completion->documents()->where('service_requirement_id', $this->requiredDoc->id)->count());

        $current = $completion->currentDocuments()->firstOrFail();
        $this->assertSame(2, $current->version);

        $this->actingAs($this->admin);

        Livewire::test(CompletionShow::class, ['application' => $this->application->id])
            ->call('openNoteDrawer', $current->id, 'approved')
            ->call('submitVerification')
            ->call('openDecision', 'approve')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $application = $this->application->fresh(['completionLetter', 'issuedLetter']);
        $this->assertSame(ApplicationStatus::Completed, $application->status);
        $this->assertSame(CompletionStatus::Approved, $completion->fresh()->status);

        $letter = $application->completionLetter;
        $this->assertNotNull($letter);
        $this->assertSame(LetterType::Completion, $letter->letter_type);
        $this->assertNotSame($application->issuedLetter->letter_number, $letter->letter_number);
        $this->assertStringContainsString('SURAT KETERANGAN TELAH SELESAI MELAKSANAKAN PENELITIAN', $letter->body_html);
        Storage::disk('public')->assertExists($letter->pdf_path);

        $this->get(route('letters.verify', $letter->verification_uuid))
            ->assertOk()
            ->assertSee($letter->letter_number)
            ->assertSee('Pemohon Selesai');
    }

    public function test_reject_requires_notes(): void
    {
        $this->submitAsPemohon();
        $this->actingAs($this->admin);

        Livewire::test(CompletionShow::class, ['application' => $this->application->id])
            ->call('openDecision', 'reject')
            ->call('submitDecision')
            ->assertHasErrors(['notes']);

        Livewire::test(CompletionShow::class, ['application' => $this->application->id])
            ->call('openDecision', 'reject')
            ->set('decisionNotes', 'Kegiatan tidak sesuai izin.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame(ApplicationStatus::CompletionRejected, $this->application->fresh()->status);
    }

    public function test_other_pemohon_cannot_open_confirmation(): void
    {
        $other = User::factory()->create(['is_active' => true]);
        $other->syncRoles(['Pemohon']);
        Applicant::factory()->create(['user_id' => $other->id]);

        $this->actingAs($other)
            ->get(route('completion.confirm', $this->application))
            ->assertForbidden();
    }

    public function test_confirmation_unavailable_before_permit_issued(): void
    {
        $this->application->update(['status' => ApplicationStatus::AwaitingApproval->value]);

        $this->actingAs($this->pemohon);

        Livewire::test(ConfirmForm::class, ['application' => $this->application->id])
            ->assertRedirect(route('completion.mine'));

        $this->assertNull($this->application->fresh()->activityCompletion);
    }

    public function test_pemohon_cannot_open_admin_completion_menu(): void
    {
        $this->actingAs($this->pemohon)
            ->get(route('completion.index'))
            ->assertForbidden();
    }

    public function test_admin_index_lists_awaiting_verification(): void
    {
        $this->submitAsPemohon();

        $this->actingAs($this->admin)
            ->get(route('completion.awaiting-verification'))
            ->assertOk()
            ->assertSee($this->application->registration_number);
    }
}
