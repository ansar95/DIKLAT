<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Livewire\Magang\Peserta\Index as PesertaIndex;
use App\Livewire\Magang\SuratMasuk\Form;
use App\Livewire\Magang\SuratMasuk\Index;
use App\Livewire\MasterData\ServiceRequirements\Index as RequirementsIndex;
use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\Major;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Services\Magang\MagangSuratMasukService;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangSuratMasukStatus;
use App\Support\Enums\RequirementCategory;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class MagangSuratMasukTest extends TestCase
{
    use RefreshDatabase;

    protected Campus $campus;

    protected StudyProgram $program;

    protected Major $major;

    protected EducationLevel $level;

    protected ServiceRequirement $pengantar;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(MagangSeeder::class);

        $this->campus = Campus::factory()->create(['name' => 'Universitas Hasanuddin', 'is_active' => true]);
        $this->program = StudyProgram::factory()->create(['campus_id' => $this->campus->id, 'name' => 'Keperawatan', 'is_active' => true]);
        $this->major = Major::factory()->create(['study_program_id' => $this->program->id, 'name' => 'Ilmu Keperawatan', 'is_active' => true]);
        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->pengantar = ServiceRequirement::query()->internship()->where('code', 'SURAT_PENGANTAR_KAMPUS')->firstOrFail();
    }

    public function test_seeder_creates_internship_requirement_without_service(): void
    {
        $this->assertNull($this->pengantar->service_id);
        $this->assertSame(RequirementCategory::Internship, $this->pengantar->category);
        $this->assertTrue($this->pengantar->is_required);
        $this->assertTrue($this->pengantar->is_active);

        $this->seed(MagangSeeder::class);
        $this->assertSame(1, ServiceRequirement::query()->internship()->count());
    }

    public function test_pages_render_for_admin(): void
    {
        $this->get(route('magang.surat-masuk.index'))->assertOk()->assertSee('Surat Masuk Magang');
        $this->get(route('magang.surat-masuk.create'))->assertOk()->assertSee('Peserta Magang');
        $this->get(route('magang.peserta.index'))->assertOk()->assertSee('Peserta Magang');
    }

    public function test_admin_can_create_letter_with_multiple_participants_from_ui(): void
    {
        $component = $this->fillLetter(Livewire::test(Form::class));
        $component->call('addParticipant')->call('addParticipant');

        foreach (['Ahmad', 'Budi', 'Citra'] as $index => $name) {
            $this->fillParticipant($component, $index, ['full_name' => $name]);
        }

        $component->call('save')->assertHasNoErrors();

        $surat = MagangSuratMasuk::query()->with('peserta.dokumenAktif')->sole();
        $this->assertSame('123/UNHAS/IX/2026', $surat->letter_number);
        $this->assertSame(MagangSuratMasukStatus::AwaitingVerification, $surat->status);
        $this->assertStringEndsWith('.pdf', $surat->file_original_name);
        $this->assertNotSame($surat->file_original_name, basename($surat->file_path));
        Storage::disk('local')->assertExists($surat->file_path);

        $this->assertCount(3, $surat->peserta);
        $year = now()->year;
        $numbers = $surat->peserta->sortBy('registration_number')->pluck('registration_number')->values()->all();
        $this->assertSame(["MAG-{$year}-000001", "MAG-{$year}-000002", "MAG-{$year}-000003"], $numbers);

        foreach ($surat->peserta as $peserta) {
            $this->assertSame(MagangPesertaStatus::AwaitingVerification, $peserta->status);
            $this->assertCount(1, $peserta->dokumenAktif);
            $this->assertSame($this->pengantar->id, $peserta->dokumenAktif->first()->service_requirement_id);
            Storage::disk('local')->assertExists($peserta->dokumenAktif->first()->file_path);
        }

        $component->assertRedirect(route('magang.surat-masuk.show', $surat->id));

        $this->get(route('magang.surat-masuk.show', $surat))
            ->assertOk()
            ->assertSee('Ahmad')
            ->assertSee("MAG-{$year}-000003")
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('3 Peserta');
    }

    public function test_validation_messages_are_indonesian_and_nothing_is_saved(): void
    {
        $component = Livewire::test(Form::class)
            ->set('participants.0.email', 'bukan-email')
            ->set('participants.0.phone', 'nomor-salah')
            ->set('participants.0.birth_date', 'bukan-tanggal')
            ->call('save');

        $component->assertHasErrors([
            'letter_number', 'letter_date', 'campus_id', 'subject', 'letter_file',
            'participants.0.full_name', 'participants.0.gender', 'participants.0.education_level_id',
            'participants.0.study_program_id', 'participants.0.email', 'participants.0.phone', 'participants.0.birth_date',
        ]);

        $errors = $component->errors();
        $this->assertSame('Nomor surat wajib diisi.', $errors->first('letter_number'));
        $this->assertSame('File surat masuk wajib diunggah.', $errors->first('letter_file'));
        $this->assertSame('Nama lengkap wajib diisi.', $errors->first('participants.0.full_name'));
        $this->assertSame('Email harus berupa alamat email yang valid.', $errors->first('participants.0.email'));
        $this->assertSame('Tanggal lahir harus berupa tanggal yang valid.', $errors->first('participants.0.birth_date'));
        $this->assertStringContainsString('Nomor HP tidak valid', $errors->first('participants.0.phone'));

        $this->assertSame(0, MagangSuratMasuk::query()->count());
        $this->assertSame(0, MagangPeserta::query()->count());
    }

    public function test_required_document_and_letter_file_type_are_checked(): void
    {
        $filesBefore = Storage::disk('local')->allFiles('magang');
        $component = $this->fillLetter(Livewire::test(Form::class), withFile: false);
        $component->set('letter_file', UploadedFile::fake()->create('surat.exe', 10, 'application/octet-stream'));
        $component->assertHasErrors('letter_file');

        $component->set('letter_file', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
        $this->fillParticipant($component, 0, ['full_name' => 'Tanpa Dokumen'], withDocument: false);

        $key = $component->get('participants')[0]['key'];
        $component->set("documents.{$key}.{$this->pengantar->id}", UploadedFile::fake()->create('virus.exe', 10));
        $component->assertHasErrors("documents.{$key}.{$this->pengantar->id}");

        $component->call('save');
        $component->assertHasErrors("documents.{$key}.{$this->pengantar->id}");
        $this->assertStringContainsString('wajib diunggah', $component->errors()->first("documents.{$key}.{$this->pengantar->id}"));

        $this->assertSame(0, MagangSuratMasuk::query()->count());
        $this->assertSame(0, MagangPeserta::query()->count());
        $this->assertSame($filesBefore, Storage::disk('local')->allFiles('magang'));
    }

    public function test_saving_is_atomic_when_one_participant_is_invalid(): void
    {
        $otherCampus = Campus::factory()->create(['is_active' => true]);
        $foreignProgram = StudyProgram::factory()->create(['campus_id' => $otherCampus->id, 'is_active' => true]);

        $filesBefore = Storage::disk('local')->allFiles('magang');
        $participants = [];

        foreach (range(1, 10) as $i) {
            $participants[] = [
                'data' => MagangPesertaData::fromArray($this->participantPayload([
                    'full_name' => "Peserta {$i}",
                    'study_program_id' => $i === 10 ? $foreignProgram->id : $this->program->id,
                    'major_id' => null,
                ])),
                'documents' => [$this->pengantar->id => UploadedFile::fake()->create("pengantar-{$i}.pdf", 50, 'application/pdf')],
            ];
        }

        try {
            app(MagangSuratMasukService::class)->save(
                null,
                MagangSuratMasukData::fromArray($this->letterPayload()),
                UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
                $participants,
            );
            $this->fail('ValidationException diharapkan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('participants.9.study_program_id', $e->errors());
        }

        $this->assertSame(0, MagangSuratMasuk::withTrashed()->count());
        $this->assertSame(0, MagangPeserta::withTrashed()->count());
        $this->assertSame(0, MagangDokumenPeserta::withTrashed()->count());
        $this->assertSame($filesBefore, Storage::disk('local')->allFiles('magang'));
    }

    public function test_edit_adds_participant_keeps_registration_numbers_and_versions_documents(): void
    {
        $surat = $this->createLetterViaService(['Ahmad']);
        $ahmad = $surat->peserta->first();
        $originalNumber = $ahmad->registration_number;
        $firstDoc = $ahmad->dokumenAktif->first();

        $component = Livewire::withQueryParams(['tambah-peserta' => 1])
            ->test(Form::class, ['suratMasuk' => $surat->id]);

        $this->assertCount(2, $component->get('participants'));
        $component->assertSet('letter_number', $surat->letter_number);

        $ahmadKey = $component->get('participants')[0]['key'];
        $component
            ->set('participants.0.full_name', 'Ahmad Baru')
            ->set("documents.{$ahmadKey}.{$this->pengantar->id}", UploadedFile::fake()->create('pengantar-v2.pdf', 60, 'application/pdf'));
        $this->fillParticipant($component, 1, ['full_name' => 'Dedi']);

        $component->call('save')->assertHasNoErrors();

        $ahmad->refresh();
        $this->assertSame('Ahmad Baru', $ahmad->full_name);
        $this->assertSame($originalNumber, $ahmad->registration_number);

        $docs = MagangDokumenPeserta::query()->where('peserta_id', $ahmad->id)->orderBy('version')->get();
        $this->assertCount(2, $docs);
        $this->assertFalse($docs[0]->is_current);
        $this->assertSame($firstDoc->id, $docs[0]->id);
        $this->assertTrue($docs[1]->is_current);
        $this->assertSame(2, $docs[1]->version);

        $dedi = MagangPeserta::query()->where('full_name', 'Dedi')->sole();
        $this->assertSame('MAG-'.now()->year.'-000002', $dedi->registration_number);
        $this->assertSame($surat->id, $dedi->surat_masuk_id);
    }

    public function test_list_supports_search_and_filters(): void
    {
        $this->createLetterViaService(['Ahmad'], ['letter_number' => '001/UNHAS/2026', 'subject' => 'Praktik Keperawatan']);
        $otherCampus = Campus::factory()->create(['name' => 'Politeknik Kesehatan', 'is_active' => true]);
        $otherProgram = StudyProgram::factory()->create(['campus_id' => $otherCampus->id, 'is_active' => true]);
        $this->createLetterViaService(['Zaki'], [
            'letter_number' => '777/POLTEK/2026',
            'campus_id' => $otherCampus->id,
            'received_date' => now()->subDays(20)->toDateString(),
            'letter_date' => now()->subDays(25)->toDateString(),
        ], ['study_program_id' => $otherProgram->id, 'major_id' => null]);

        Livewire::test(Index::class)
            ->assertSee('001/UNHAS/2026')
            ->assertSee('777/POLTEK/2026')
            ->set('search', 'Zaki')
            ->assertSee('777/POLTEK/2026')
            ->assertDontSee('001/UNHAS/2026')
            ->set('search', '')
            ->set('campus_id', $this->campus->id)
            ->assertSee('001/UNHAS/2026')
            ->assertDontSee('777/POLTEK/2026')
            ->set('campus_id', '')
            ->set('date_from', now()->subDays(5)->toDateString())
            ->assertSee('001/UNHAS/2026')
            ->assertDontSee('777/POLTEK/2026');

        Livewire::test(PesertaIndex::class)
            ->assertSee('Ahmad')
            ->assertSee('Zaki')
            ->set('search', 'Ahmad')
            ->assertDontSee('Zaki');
    }

    public function test_delete_soft_deletes_letter_and_participants(): void
    {
        $surat = $this->createLetterViaService(['Ahmad', 'Budi']);

        Livewire::test(Index::class)
            ->call('confirmDelete', $surat->id)
            ->call('delete');

        $this->assertSoftDeleted('magang_surat_masuk', ['id' => $surat->id]);
        $this->assertSame(0, MagangPeserta::query()->count());
        $this->assertSame(2, MagangPeserta::onlyTrashed()->count());
    }

    public function test_files_are_served_only_to_authorized_users(): void
    {
        $surat = $this->createLetterViaService(['Ahmad']);
        $doc = $surat->peserta->first()->dokumenAktif->first();

        $this->get(route('magang.surat-masuk.file', $surat))->assertOk();
        $this->get(route('magang.peserta.dokumen', $doc))->assertOk();

        $pemohon = User::factory()->create(['is_active' => true]);
        $pemohon->syncRoles(['Pemohon']);
        $this->actingAs($pemohon);

        $this->get(route('magang.surat-masuk.file', $surat))->assertForbidden();
        $this->get(route('magang.peserta.dokumen', $doc))->assertForbidden();
        $this->get(route('magang.surat-masuk.index'))->assertForbidden();
        $this->get(route('magang.peserta.show', $surat->peserta->first()))->assertForbidden();
    }

    public function test_view_only_role_cannot_create_or_edit(): void
    {
        $surat = $this->createLetterViaService(['Ahmad']);

        $direktur = User::factory()->create(['is_active' => true]);
        $direktur->syncRoles(['Direktur']);
        $this->actingAs($direktur);

        $this->get(route('magang.surat-masuk.index'))->assertOk();
        $this->get(route('magang.surat-masuk.show', $surat))->assertOk();
        $this->get(route('magang.surat-masuk.create'))->assertForbidden();
        $this->get(route('magang.surat-masuk.edit', $surat))->assertForbidden();
    }

    public function test_master_requirement_supports_internship_category_without_service(): void
    {
        Livewire::test(RequirementsIndex::class)
            ->call('openCreate')
            ->set('category', RequirementCategory::Internship->value)
            ->set('name', 'Surat Pernyataan')
            ->set('code', 'SURAT_PERNYATAAN')
            ->set('is_required', false)
            ->set('allowed_mimes', 'pdf')
            ->set('max_size_kb', 2048)
            ->call('save')
            ->assertHasNoErrors();

        $requirement = ServiceRequirement::query()->where('code', 'SURAT_PERNYATAAN')->sole();
        $this->assertNull($requirement->service_id);
        $this->assertSame(RequirementCategory::Internship, $requirement->category);

        Livewire::test(RequirementsIndex::class)
            ->call('openCreate')
            ->set('category', RequirementCategory::Application->value)
            ->set('name', 'Tanpa Layanan')
            ->set('code', 'TANPA_LAYANAN')
            ->call('save')
            ->assertHasErrors('service_id');
    }

    protected function fillLetter(Testable $component, bool $withFile = true): Testable
    {
        $component
            ->set('letter_number', '123/UNHAS/IX/2026')
            ->set('letter_date', now()->subDays(3)->toDateString())
            ->set('received_date', now()->subDay()->toDateString())
            ->set('campus_id', $this->campus->id)
            ->set('subject', 'Permohonan Praktik Kerja Lapangan');

        if ($withFile) {
            $component->set('letter_file', UploadedFile::fake()->create('surat-unhas.pdf', 120, 'application/pdf'));
        }

        return $component;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function fillParticipant(Testable $component, int $index, array $overrides = [], bool $withDocument = true): void
    {
        foreach ($this->participantPayload($overrides) as $field => $value) {
            $component->set("participants.{$index}.{$field}", (string) $value);
        }

        if ($withDocument) {
            $key = $component->get('participants')[$index]['key'];
            $component->set("documents.{$key}.{$this->pengantar->id}", UploadedFile::fake()->create("pengantar-{$index}.pdf", 80, 'application/pdf'));
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function participantPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Mahasiswa',
            'nim' => 'C051221001',
            'birth_place' => 'Makassar',
            'birth_date' => '2003-05-10',
            'gender' => 'male',
            'address' => 'Jl. Perintis Kemerdekaan',
            'phone' => '081234567890',
            'email' => 'mahasiswa@example.com',
            'education_level_id' => $this->level->id,
            'study_program_id' => $this->program->id,
            'major_id' => $this->major->id,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function letterPayload(array $overrides = []): array
    {
        return array_merge([
            'letter_number' => '123/UNHAS/IX/2026',
            'letter_date' => now()->subDays(3)->toDateString(),
            'received_date' => now()->subDay()->toDateString(),
            'campus_id' => $this->campus->id,
            'subject' => 'Permohonan Praktik Kerja Lapangan',
            'notes' => null,
        ], $overrides);
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, mixed>  $letter
     * @param  array<string, mixed>  $participant
     */
    protected function createLetterViaService(array $names, array $letter = [], array $participant = []): MagangSuratMasuk
    {
        $participants = array_map(fn (string $name) => [
            'data' => MagangPesertaData::fromArray($this->participantPayload(array_merge($participant, ['full_name' => $name]))),
            'documents' => [$this->pengantar->id => UploadedFile::fake()->create('pengantar.pdf', 50, 'application/pdf')],
        ], $names);

        return app(MagangSuratMasukService::class)->save(
            null,
            MagangSuratMasukData::fromArray($this->letterPayload($letter)),
            UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            $participants,
        );
    }
}
