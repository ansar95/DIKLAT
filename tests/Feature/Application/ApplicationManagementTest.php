<?php

namespace Tests\Feature\Application;

use App\Livewire\Applications\Form;
use App\Livewire\Applications\Index;
use App\Livewire\Applications\Show;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Master\HospitalUnit;
use App\Models\Master\ResearchType;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\User;
use App\Services\Application\ApplicationService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{applicant: Applicant, service: Service, unit: HospitalUnit, researchType: ResearchType, requirement: ServiceRequirement}
     */
    protected function seedBase(): array
    {
        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create([
            'code' => 'PEN',
            'name' => 'Penelitian',
            'sla_days' => 7,
        ]);
        $unit = HospitalUnit::factory()->create();
        $researchType = ResearchType::factory()->create();
        $requirement = ServiceRequirement::factory()->create([
            'service_id' => $service->id,
            'is_required' => true,
            'allowed_mimes' => 'pdf',
            'max_size_kb' => 2048,
        ]);

        return compact('applicant', 'service', 'unit', 'researchType', 'requirement');
    }

    public function test_application_index_page_renders(): void
    {
        $this->seedBase();
        Application::factory()->research()->create(['title' => 'Judul Uji Penelitian']);

        $this->get(route('applications.index'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Judul Uji Penelitian');
    }

    public function test_draft_application_can_be_saved(): void
    {
        ['applicant' => $applicant, 'service' => $service, 'unit' => $unit] = $this->seedBase();

        Livewire::test(Form::class)
            ->set([
                'applicant_id' => $applicant->id,
                'service_id' => $service->id,
                'type' => ApplicationType::ResearchPermit->value,
                'application_title' => 'Draft Penelitian A',
                'hospital_unit_ids' => [$unit->id],
                'step' => 2,
            ])
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('applications', [
            'title' => 'Draft Penelitian A',
            'status' => ApplicationStatus::Draft->value,
            'registration_number' => null,
        ]);
    }

    public function test_application_can_be_submitted_with_required_document(): void
    {
        Storage::fake('public');

        [
            'applicant' => $applicant,
            'service' => $service,
            'unit' => $unit,
            'researchType' => $researchType,
            'requirement' => $requirement,
        ] = $this->seedBase();

        $file = UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf');

        Livewire::test(Form::class)
            ->set('applicant_id', $applicant->id)
            ->set('service_id', $service->id)
            ->set('type', ApplicationType::ResearchPermit->value)
            ->set('application_title', 'Penelitian Lengkap')
            ->set('background', 'Latar belakang')
            ->set('lead_researcher_name', $applicant->full_name)
            ->set('start_date', now()->toDateString())
            ->set('end_date', now()->addMonth()->toDateString())
            ->set('hospital_unit_ids', [$unit->id])
            ->set('uploads.'.$requirement->id, $file)
            ->set('documentNumbers.'.$requirement->id, '123/UNHAS/PEN/2026')
            ->set('step', 4)
            ->call('submit')
            ->assertHasNoErrors();

        $application = Application::query()->first();

        $this->assertNotNull($application);
        $this->assertSame(ApplicationStatus::AwaitingVerification, $application->status);
        $this->assertNotNull($application->registration_number);
        $this->assertDatabaseHas('application_documents', [
            'application_id' => $application->id,
            'service_requirement_id' => $requirement->id,
            'document_number' => '123/UNHAS/PEN/2026',
        ]);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'submitted',
        ]);
    }

    public function test_application_detail_page_renders(): void
    {
        $this->seedBase();
        $application = Application::factory()->research()->create([
            'title' => 'Detail Penelitian',
        ]);

        $this->get(route('applications.show', $application))
            ->assertOk()
            ->assertSeeLivewire(Show::class)
            ->assertSee('Detail Penelitian');
    }

    public function test_pemohon_only_sees_own_applications(): void
    {
        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->assignRole('Pemohon');

        $ownApplicant = Applicant::factory()->create([
            'user_id' => $pemohon->id,
            'full_name' => 'Pemohon Sendiri',
        ]);
        $otherApplicant = Applicant::factory()->create([
            'full_name' => 'Pemohon Lain',
        ]);

        Application::factory()->research()->create([
            'applicant_id' => $ownApplicant->id,
            'title' => 'Pengajuan Milik Saya',
        ]);
        Application::factory()->research()->create([
            'applicant_id' => $otherApplicant->id,
            'title' => 'Pengajuan Orang Lain',
        ]);

        $this->actingAs($pemohon);

        $titles = app(ApplicationService::class)
            ->list(['per_page' => 50])
            ->pluck('title')
            ->all();

        $this->assertContains('Pengajuan Milik Saya', $titles);
        $this->assertNotContains('Pengajuan Orang Lain', $titles);
    }

    public function test_pemohon_cannot_view_other_application_detail(): void
    {
        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->assignRole('Pemohon');
        Applicant::factory()->create(['user_id' => $pemohon->id]);

        $other = Application::factory()->research()->create([
            'title' => 'Rahasia Orang Lain',
        ]);

        $this->actingAs($pemohon);

        $this->get(route('applications.show', $other))->assertNotFound();
    }

    public function test_pemohon_create_form_skips_applicant_selection(): void
    {
        $pemohon = User::factory()->create(['is_active' => true, 'name' => 'Pemohon Form']);
        $pemohon->assignRole('Pemohon');
        $applicant = Applicant::factory()->create([
            'user_id' => $pemohon->id,
            'full_name' => 'Pemohon Form',
        ]);

        $this->actingAs($pemohon);

        Livewire::test(Form::class)
            ->assertSet('skipApplicantStep', true)
            ->assertSet('step', 2)
            ->assertSet('applicant_id', $applicant->id)
            ->assertSee('Pilih Jenis Layanan')
            ->assertDontSee('Pilih Pemohon')
            ->assertSee('Jenis Layanan');
    }

    public function test_pemohon_can_reupload_only_documents_marked_for_revision(): void
    {
        Storage::fake('public');

        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->assignRole('Pemohon');
        $applicant = Applicant::factory()->create(['user_id' => $pemohon->id]);

        $service = Service::factory()->create(['code' => 'PEN', 'sla_days' => 7]);
        $needRevisionReq = ServiceRequirement::factory()->create([
            'service_id' => $service->id,
            'name' => 'Proposal Revisi',
            'is_required' => true,
            'allowed_mimes' => 'pdf',
            'max_size_kb' => 2048,
        ]);
        $approvedReq = ServiceRequirement::factory()->create([
            'service_id' => $service->id,
            'name' => 'Surat Pengantar',
            'is_required' => true,
            'allowed_mimes' => 'pdf',
            'max_size_kb' => 2048,
        ]);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'status' => ApplicationStatus::RevisionRequired,
            'title' => 'Pengajuan Perlu Revisi',
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0888',
            'submitted_at' => now()->subDay(),
        ]);

        $revisionDoc = ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'service_requirement_id' => $needRevisionReq->id,
            'original_name' => 'proposal-lama.pdf',
            'file_path' => 'applications/'.$application->id.'/proposal-lama.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'verification_status' => DocumentVerificationStatus::RevisionRequired,
            'verification_notes' => 'Tanda tangan belum lengkap',
        ]);
        $approvedDoc = ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'service_requirement_id' => $approvedReq->id,
            'original_name' => 'pengantar.pdf',
            'file_path' => 'applications/'.$application->id.'/pengantar.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'verification_status' => DocumentVerificationStatus::Approved,
        ]);

        Storage::disk('public')->put($revisionDoc->file_path, 'old');
        Storage::disk('public')->put($approvedDoc->file_path, 'ok');

        $this->actingAs($pemohon);

        Livewire::test(Show::class, ['application' => $application->id])
            ->assertSee('Pengajuan perlu revisi dokumen')
            ->assertSee('Unggah Ulang')
            ->assertSee('Tanda tangan belum lengkap')
            ->call('openReplace', $approvedDoc->id)
            ->assertSet('replacingDocumentId', null)
            ->call('openReplace', $revisionDoc->id)
            ->assertSet('replacingDocumentId', $revisionDoc->id)
            ->set('replacementDocumentNumber', '456/REV/2026')
            ->set('replacementFile', UploadedFile::fake()->create('proposal-baru.pdf', 120, 'application/pdf'))
            ->call('replaceDocument')
            ->assertHasNoErrors();

        $revisionDoc->refresh();
        $application->refresh();

        $this->assertSame(DocumentVerificationStatus::Pending, $revisionDoc->verification_status);
        $this->assertSame('proposal-baru.pdf', $revisionDoc->original_name);
        $this->assertSame('456/REV/2026', $revisionDoc->document_number);
        $this->assertSame(ApplicationStatus::AwaitingVerification, $application->status);
        $this->assertSame(DocumentVerificationStatus::Approved, $approvedDoc->fresh()->verification_status);
    }
}
