<?php

namespace Tests\Feature\Approval;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Master\HospitalUnit;
use App\Models\Master\LetterTemplate;
use App\Models\Master\ResearchType;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\Signatory;
use App\Services\Approval\LetterBodyRenderer;
use App\Support\Enums\ApplicationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResearchLetterTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_research_letter_body_contains_official_structure(): void
    {
        $service = Service::factory()->create(['code' => 'PEN', 'name' => 'Penelitian']);
        $researchType = ResearchType::factory()->create(['name' => 'Penelitian Observasional']);
        $unitA = HospitalUnit::factory()->create(['name' => 'IGD']);
        $unitB = HospitalUnit::factory()->create(['name' => 'Rawat Inap']);

        $applicant = Applicant::factory()->create([
            'full_name' => 'Andi Pratama',
            'nim' => 'C04120099',
            'phone' => '081234567890',
            'domicile_address' => 'Jl. Melati No. 10',
        ]);

        $application = Application::factory()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'title' => 'Studi Mutu Pelayanan IGD',
            'start_date' => '2026-08-01',
            'end_date' => '2026-09-30',
            'form_data' => ['research_type_id' => $researchType->id],
        ]);
        $application->hospitalUnits()->sync([$unitA->id, $unitB->id]);

        $requirement = ServiceRequirement::factory()->create([
            'service_id' => $service->id,
            'name' => 'Surat Permohonan Penelitian',
            'code' => 'SPP',
        ]);

        ApplicationDocument::query()->create([
            'application_id' => $application->id,
            'service_requirement_id' => $requirement->id,
            'document_number' => '001/UNEX/2026',
            'original_name' => 'permohonan.pdf',
            'file_path' => 'applications/demo/permohonan.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $this->actingAsUserId(),
        ]);

        $template = LetterTemplate::factory()->create([
            'service_id' => $service->id,
            'name' => 'Surat Izin Penelitian',
            'body' => <<<'HTML'
<p class="judul-surat"><u>IZIN PENELITIAN</u></p>
<p class="nomor-surat">Nomor : {{nomor_surat}}</p>
{{tabel_dasar}}
<p class="mengizinkan">M E N G I Z I N K A N</p>
<p>{{nama_nim}} / {{institusi_prodi}} / {{alamat_pemohon}} / {{telepon_pemohon}}</p>
<p>{{judul_penelitian_quoted}} / {{jenis_penelitian}} / {{lama_penelitian_range}}</p>
HTML,
        ]);

        $signatory = Signatory::factory()->create([
            'name' => 'Dr. Penandatangan',
            'nip' => '197001011990031001',
            'position' => 'Direktur',
        ]);

        $html = app(LetterBodyRenderer::class)->render(
            $template,
            $application->fresh(['applicant.campus', 'applicant.studyProgram', 'applicant.major', 'service', 'hospitalUnits', 'documents.requirement']),
            $signatory,
            'DIKLAT/SRT/PEN/2026/0007',
            url('/verifikasi-surat/demo-uuid'),
        );

        $this->assertStringContainsString('IZIN PENELITIAN', $html);
        $this->assertStringContainsString('DIKLAT/SRT/PEN/2026/0007', $html);
        $this->assertStringContainsString('DASAR', $html);
        $this->assertStringContainsString('Lokasi Penelitian', $html);
        $this->assertStringContainsString('Tanggal Surat', $html);
        $this->assertStringContainsString('Surat Permohonan Penelitian', $html);
        $this->assertStringContainsString('Nomor 001/UNEX/2026', $html);
        $this->assertStringContainsString('IGD', $html);
        $this->assertStringContainsString('Rawat Inap', $html);
        $this->assertStringContainsString('Andi Pratama/C04120099', $html);
        $this->assertStringContainsString('081234567890', $html);
        $this->assertStringContainsString('STUDI MUTU PELAYANAN IGD', $html);
        $this->assertStringContainsString('Penelitian Observasional', $html);
        $this->assertStringContainsString('sampai dengan', $html);
        $this->assertStringContainsString('Agustus', $html);
    }

    protected function actingAsUserId(): string
    {
        return (string) auth()->id();
    }
}
