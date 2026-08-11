<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Master\HospitalUnit;
use App\Models\Master\Service;
use App\Models\RegistrationSequence;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Illuminate\Database\Seeder;

class ApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $applicants = Applicant::query()->limit(5)->get();
        $units = HospitalUnit::query()->active()->limit(3)->pluck('id');
        $pen = Service::query()->where('code', 'PEN')->first();
        $data = Service::query()->where('code', 'DATA')->first();

        if ($applicants->isEmpty() || ! $pen || ! $data || $units->isEmpty()) {
            return;
        }

        foreach ($applicants->take(3) as $index => $applicant) {
            $application = Application::factory()->research()->create([
                'applicant_id' => $applicant->id,
                'service_id' => $pen->id,
                'status' => ApplicationStatus::Draft,
                'form_data' => [
                    'background' => 'Latar belakang contoh untuk seeder.',
                    'objectives' => 'Mengetahui praktik pelayanan.',
                    'benefits' => 'Manfaat bagi institusi pendidikan.',
                    'method' => 'Deskriptif kualitatif',
                    'location' => 'RSUD Daya',
                    'researcher_count' => 1,
                    'lead_researcher_name' => $applicant->full_name,
                ],
            ]);

            $application->hospitalUnits()->sync($units->take(2)->all());
        }

        $submitted = Application::factory()->dataCollection()->create([
            'applicant_id' => $applicants->first()->id,
            'service_id' => $data->id,
            'status' => ApplicationStatus::AwaitingVerification,
            'registration_number' => 'DIKLAT/DATA/'.now()->year.'/0001',
            'submitted_at' => now()->subDay(),
            'sla_due_at' => now()->addDays(4),
            'type' => ApplicationType::DataCollectionPermit,
            'title' => 'Pengambilan Data Rekam Medis',
            'form_data' => [
                'purpose' => 'Mengambil data sekunder untuk skripsi.',
                'collection_type' => 'skripsi',
                'collection_type_other' => null,
                'participant_mode' => 'individual',
                'member_count' => 1,
                'location' => 'Instalasi Rekam Medis',
                'notes' => 'Contoh data seeder.',
            ],
        ]);

        $submitted->hospitalUnits()->sync($units->take(1)->all());

        $year = (int) now()->year;
        $sequence = RegistrationSequence::query()->firstOrCreate(
            [
                'service_code' => 'DATA',
                'year' => $year,
            ],
            [
                'last_sequence' => 0,
            ],
        );
        $sequence->last_sequence = max((int) $sequence->last_sequence, 1);
        $sequence->save();
    }
}
