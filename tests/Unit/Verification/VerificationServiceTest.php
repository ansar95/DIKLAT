<?php

namespace Tests\Unit\Verification;

use App\DTOs\Verification\DocumentVerificationData;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Services\Verification\VerificationService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\DocumentVerificationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_approve_when_required_document_still_pending(): void
    {
        Storage::fake('public');
        Mail::fake();

        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create(['code' => 'PEN']);
        $reqA = ServiceRequirement::factory()->create(['service_id' => $service->id, 'is_required' => true]);
        $reqB = ServiceRequirement::factory()->create(['service_id' => $service->id, 'is_required' => true]);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'status' => ApplicationStatus::AwaitingVerification,
            'submitted_at' => now(),
            'registration_number' => 'DIKLAT/PEN/2026/0100',
        ]);

        $docA = ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'service_requirement_id' => $reqA->id,
            'original_name' => 'a.pdf',
            'file_path' => 'a.pdf',
            'verification_status' => DocumentVerificationStatus::Pending,
        ]);

        ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'service_requirement_id' => $reqB->id,
            'original_name' => 'b.pdf',
            'file_path' => 'b.pdf',
            'verification_status' => DocumentVerificationStatus::Pending,
        ]);

        $serviceApp = app(VerificationService::class);
        $serviceApp->startVerification($application->id);
        $updated = $serviceApp->verifyDocument($application->id, DocumentVerificationData::fromArray([
            'document_id' => $docA->id,
            'status' => DocumentVerificationStatus::Approved->value,
        ]));

        $this->assertSame(ApplicationStatus::AwaitingVerification, $updated->status);
        $this->assertSame(DocumentVerificationStatus::Approved, $docA->fresh()->verification_status);
    }
}
