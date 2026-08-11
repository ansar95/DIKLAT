<?php

namespace Database\Factories;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Master\Service;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    public function definition(): array
    {
        $type = fake()->randomElement(ApplicationType::cases());
        $service = Service::query()->where('code', $type->serviceCode())->first()
            ?? Service::factory()->create(['code' => $type->serviceCode()]);

        return [
            'registration_number' => null,
            'applicant_id' => Applicant::factory(),
            'service_id' => $service->id,
            'type' => $type,
            'status' => ApplicationStatus::Draft,
            'title' => fake()->sentence(6),
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(37)->toDateString(),
            'form_data' => [
                'location' => 'RSUD Daya',
                'notes' => fake()->sentence(),
            ],
            'submitted_at' => null,
            'sla_due_at' => null,
            'created_by' => null,
        ];
    }

    public function research(): static
    {
        return $this->state(function (): array {
            $service = Service::query()->where('code', 'PEN')->first()
                ?? Service::factory()->create(['code' => 'PEN', 'name' => 'Penelitian']);

            return [
                'type' => ApplicationType::ResearchPermit,
                'service_id' => $service->id,
                'title' => 'Penelitian '.fake()->words(4, true),
                'form_data' => [
                    'background' => fake()->paragraph(),
                    'objectives' => fake()->sentence(),
                    'benefits' => fake()->sentence(),
                    'method' => 'Kualitatif',
                    'location' => 'RSUD Daya',
                    'researcher_count' => 1,
                    'lead_researcher_name' => fake()->name(),
                ],
            ];
        });
    }

    public function dataCollection(): static
    {
        return $this->state(function (): array {
            $service = Service::query()->where('code', 'DATA')->first()
                ?? Service::factory()->create(['code' => 'DATA', 'name' => 'Pengambilan Data']);

            return [
                'type' => ApplicationType::DataCollectionPermit,
                'service_id' => $service->id,
                'title' => 'Pengambilan Data '.fake()->words(3, true),
                'form_data' => [
                    'purpose' => fake()->sentence(),
                    'collection_type' => 'Sekiar sekunder',
                    'participant_mode' => 'individual',
                    'member_count' => 1,
                    'location' => 'RSUD Daya',
                    'notes' => fake()->sentence(),
                ],
            ];
        });
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'status' => ApplicationStatus::AwaitingVerification,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
            'sla_due_at' => now()->addDays(7),
        ]);
    }
}
