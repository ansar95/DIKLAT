<?php

namespace Tests\Feature\Verification;

use App\Livewire\Verification\Index;
use App\Livewire\Verification\Show;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Master\HospitalUnit;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VerificationManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{application: Application, document: ApplicationDocument, requirement: ServiceRequirement}
     */
    protected function seedSubmittedApplication(): array
    {
        Storage::fake('public');

        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create(['code' => 'PEN', 'sla_days' => 7]);
        $unit = HospitalUnit::factory()->create();
        $requirement = ServiceRequirement::factory()->create([
            'service_id' => $service->id,
            'is_required' => true,
            'allowed_mimes' => 'pdf',
            'max_size_kb' => 2048,
        ]);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'status' => ApplicationStatus::AwaitingVerification,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0009',
            'submitted_at' => now()->subHours(3),
            'sla_due_at' => now()->addDays(7),
            'title' => 'Penelitian Verifikasi',
        ]);

        $application->hospitalUnits()->sync([$unit->id]);

        $document = ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'service_requirement_id' => $requirement->id,
            'original_name' => 'proposal.pdf',
            'file_path' => 'applications/demo/proposal.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 12000,
            'verification_status' => DocumentVerificationStatus::Pending,
        ]);

        Storage::disk('public')->put($document->file_path, 'dummy-pdf');

        return compact('application', 'document', 'requirement');
    }

    public function test_verification_index_renders_awaiting_applications(): void
    {
        $this->seedSubmittedApplication();

        $this->get(route('verification.index'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Penelitian Verifikasi');
    }

    public function test_officer_can_approve_document_and_forward_to_tariff(): void
    {
        Mail::fake();

        ['application' => $application, 'document' => $document] = $this->seedSubmittedApplication();

        Livewire::test(Show::class, ['application' => $application->id])
            ->call('confirmApprove', $document->id)
            ->call('submitVerification')
            ->assertHasNoErrors();

        $application->refresh();
        $document->refresh();

        $this->assertSame(DocumentVerificationStatus::Approved, $document->verification_status);
        $this->assertSame(ApplicationStatus::AwaitingTariff, $application->status);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $application->id,
            'type' => 'verification_approved',
        ]);
    }

    public function test_revision_requires_notes(): void
    {
        ['application' => $application, 'document' => $document] = $this->seedSubmittedApplication();

        Livewire::test(Show::class, ['application' => $application->id])
            ->call('openNoteDrawer', $document->id, DocumentVerificationStatus::RevisionRequired->value)
            ->set('noteText', '')
            ->call('submitVerification')
            ->assertHasErrors();
    }

    public function test_revision_updates_application_status(): void
    {
        Mail::fake();

        ['application' => $application, 'document' => $document] = $this->seedSubmittedApplication();

        Livewire::test(Show::class, ['application' => $application->id])
            ->call('openNoteDrawer', $document->id, DocumentVerificationStatus::RevisionRequired->value)
            ->set('noteText', 'Halaman persetujuan belum ditandatangani.')
            ->call('submitVerification')
            ->assertHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::RevisionRequired, $application->status);
    }
}
