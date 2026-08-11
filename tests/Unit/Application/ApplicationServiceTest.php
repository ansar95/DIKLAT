<?php

namespace Tests\Unit\Application;

use App\DTOs\Application\ApplicationData;
use App\Models\Applicant;
use App\Models\Master\HospitalUnit;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Services\Application\ApplicationService;
use App\Services\Application\RegistrationNumberGenerator;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApplicationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_save_draft_and_submit_generates_registration_number(): void
    {
        Storage::fake('public');

        $applicant = Applicant::factory()->create();
        $service = Service::factory()->create(['code' => 'PEN', 'sla_days' => 5]);
        $unit = HospitalUnit::factory()->create();
        $requirement = ServiceRequirement::factory()->create([
            'service_id' => $service->id,
            'is_required' => true,
            'allowed_mimes' => 'pdf',
            'max_size_kb' => 2048,
        ]);

        $serviceApp = app(ApplicationService::class);

        $dto = ApplicationData::fromArray([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit->value,
            'title' => 'Unit Test Penelitian',
            'start_date' => null,
            'end_date' => null,
            'hospital_unit_ids' => [],
            'form_data' => [
                'background' => 'BG',
                'lead_researcher_name' => $applicant->full_name,
            ],
            'members' => [],
        ]);

        $draft = $serviceApp->saveDraft($dto);

        $this->assertSame(ApplicationStatus::Draft, $draft->status);
        $this->assertNull($draft->registration_number);

        try {
            $serviceApp->submit($draft->id);
            $this->fail('Expected ValidationException when required documents are missing.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('documents.'.$requirement->id, $e->errors());
        }

        $file = UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf');
        $draft = $serviceApp->saveDraft($dto, [$requirement->id => $file], $draft->id);
        $submitted = $serviceApp->submit($draft->id);

        $this->assertSame(ApplicationStatus::AwaitingVerification, $submitted->status);
        $this->assertNotNull($submitted->registration_number);
        $this->assertStringContainsString('DIKLAT/PEN/', $submitted->registration_number);
    }

    public function test_registration_number_format(): void
    {
        $service = Service::factory()->create(['code' => 'DATA']);
        $generator = app(RegistrationNumberGenerator::class);

        $number = $generator->generate($service);

        $this->assertStringContainsString('DIKLAT/DATA/'.now()->year.'/', $number);
    }
}
