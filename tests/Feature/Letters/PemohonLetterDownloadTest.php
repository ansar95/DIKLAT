<?php

namespace Tests\Feature\Letters;

use App\Livewire\Letters\Index as LettersIndex;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\IssuedLetter;
use App\Models\Master\Service;
use App\Models\User;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\IssuedLetterStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PemohonLetterDownloadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{pemohon: User, letter: IssuedLetter, application: Application}
     */
    protected function seedPemohonLetter(): array
    {
        Storage::fake('public');

        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->syncRoles(['Pemohon']);

        $applicant = Applicant::factory()->create([
            'user_id' => $pemohon->id,
            'full_name' => 'Pemohon Surat',
        ]);
        $service = Service::factory()->create(['code' => 'PEN', 'name' => 'Izin Penelitian']);

        $application = Application::factory()->research()->create([
            'applicant_id' => $applicant->id,
            'service_id' => $service->id,
            'type' => ApplicationType::ResearchPermit,
            'status' => ApplicationStatus::Completed,
            'registration_number' => 'DIKLAT/PEN/'.now()->year.'/0900',
            'title' => 'Penelitian Selesai',
            'submitted_at' => now()->subDays(5),
        ]);

        $path = 'letters/'.$application->id.'/surat-test.pdf';
        Storage::disk('public')->put($path, '%PDF-1.4 test letter');

        $letter = IssuedLetter::query()->create([
            'application_id' => $application->id,
            'letter_number' => 'DIKLAT/SRT/'.now()->year.'/0001',
            'verification_uuid' => (string) str()->uuid(),
            'body_html' => '<p>Surat izin</p>',
            'pdf_path' => $path,
            'qr_path' => null,
            'status' => IssuedLetterStatus::Valid->value,
            'issued_at' => now(),
            'issued_by' => User::query()->where('username', 'superadmin')->value('id'),
            'download_count' => 0,
        ]);

        return compact('pemohon', 'letter', 'application');
    }

    public function test_pemohon_can_open_surat_izin_module(): void
    {
        ['pemohon' => $pemohon, 'letter' => $letter] = $this->seedPemohonLetter();

        $this->actingAs($pemohon)
            ->get(route('letters.mine'))
            ->assertOk()
            ->assertSeeLivewire(LettersIndex::class)
            ->assertSee($letter->letter_number)
            ->assertSee('DIKLAT/PEN/'.now()->year.'/0900');
    }

    public function test_pemohon_can_download_own_letter(): void
    {
        ['pemohon' => $pemohon, 'letter' => $letter] = $this->seedPemohonLetter();

        $this->actingAs($pemohon)
            ->get(route('letters.download', $letter))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('Surat-DIKLAT-SRT-'.now()->year.'-0001.pdf');

        $this->assertSame(1, $letter->fresh()->download_count);
        $this->assertDatabaseHas('application_activities', [
            'application_id' => $letter->application_id,
            'type' => 'letter_downloaded',
        ]);
    }

    public function test_pemohon_can_preview_surat_izin_pdf(): void
    {
        ['pemohon' => $pemohon, 'letter' => $letter] = $this->seedPemohonLetter();

        $this->actingAs($pemohon)
            ->get(route('letters.preview', $letter))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($pemohon)
            ->get(route('letters.show', $letter))
            ->assertOk()
            ->assertSee($letter->letter_number)
            ->assertSee('Preview Surat Izin')
            ->assertSee('Unduh Surat Izin (PDF)');
    }

    public function test_pemohon_cannot_see_other_letters(): void
    {
        ['pemohon' => $owner] = $this->seedPemohonLetter();

        $other = User::factory()->create(['is_active' => true]);
        $other->syncRoles(['Pemohon']);
        Applicant::factory()->create(['user_id' => $other->id]);

        $this->actingAs($other)
            ->get(route('letters.mine'))
            ->assertOk()
            ->assertDontSee('DIKLAT/SRT/'.now()->year.'/0001')
            ->assertSee('Belum ada surat');
    }

    public function test_pemohon_nav_includes_surat_izin(): void
    {
        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->syncRoles(['Pemohon']);
        Applicant::factory()->create(['user_id' => $pemohon->id]);

        $this->actingAs($pemohon)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Surat Saya')
            ->assertSee(route('letters.mine', absolute: false))
            ->assertSee('Kegiatan Saya')
            ->assertSee(route('completion.mine', absolute: false));
    }
}
