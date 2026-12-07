<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPemantauanEntryData;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Events\Magang\MagangPemantauanCompleted;
use App\Livewire\Magang\Pemantauan\Index as PemantauanIndex;
use App\Livewire\Magang\Pemantauan\Show as PemantauanShow;
use App\Livewire\Magang\Penempatan\Show as PenempatanShow;
use App\Livewire\MasterData\MonitoringAspects\Index as MonitoringAspectsIndex;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPemantauanEntry;
use App\Models\Magang\MagangPemantauanHistory;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\Campus;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\EducationLevel;
use App\Models\Master\HospitalUnit;
use App\Models\Master\MonitoringAspect;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Services\Magang\MagangPemantauanService;
use App\Services\Magang\MagangSuratMasukService;
use App\Support\Enums\MagangPemantauanEvent;
use App\Support\Enums\MagangPemantauanStatus;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MonitoringAssessmentType;
use Database\Seeders\MagangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MagangPemantauanTest extends TestCase
{
    use RefreshDatabase;

    protected const ALL_YES = ['KEHADIRAN' => 'yes', 'PAKAIAN' => 'yes', 'KEPATUHAN' => 'yes', 'KOMUNIKASI' => 'yes', 'RESPON' => 'yes', 'KEAKTIFAN' => 'yes'];

    protected EducationLevel $level;

    protected HospitalUnit $roomA;

    protected HospitalUnit $roomB;

    protected ClinicalInstructor $ciA;

    protected ClinicalInstructor $ciB;

    protected MagangPemantauanService $service;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->seed(MagangSeeder::class);

        $this->level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $this->roomA = HospitalUnit::factory()->create(['name' => 'Ruang Mawar', 'is_active' => true]);
        $this->roomB = HospitalUnit::factory()->create(['name' => 'Ruang Melati', 'is_active' => true]);
        $this->ciA = ClinicalInstructor::query()->create(['name' => 'Ns. Andi', 'is_active' => true]);
        $this->ciB = ClinicalInstructor::query()->create(['name' => 'Ns. Budi', 'is_active' => true]);

        $this->service = app(MagangPemantauanService::class);
        $this->admin = $this->userWithRole('Admin Diklat');
        $this->actingAs($this->admin);
    }

    public function test_seeder_creates_default_aspects_and_permissions(): void
    {
        $aspects = MonitoringAspect::query()->ordered()->get();

        $this->assertSame(array_keys(self::ALL_YES), $aspects->pluck('code')->all());
        $this->assertSame([1, 2, 3, 4, 5, 6], $aspects->pluck('sort_order')->all());
        $this->assertTrue($aspects->every(fn ($a) => $a->assessment_type === MonitoringAssessmentType::YesNo && $a->is_required && $a->is_active));

        foreach (['view', 'view_all', 'create', 'edit', 'complete'] as $ability) {
            $this->assertTrue($this->admin->hasEffectivePermission('magang_monitoring.'.$ability), $ability);
        }

        $direktur = $this->userWithRole('Direktur');
        $this->assertTrue($direktur->hasEffectivePermission('magang_monitoring.view_all'));
        $this->assertFalse($direktur->hasEffectivePermission('magang_monitoring.create'));

        $this->seed(MagangSeeder::class);
        $this->assertSame(6, MonitoringAspect::query()->count());
    }

    public function test_first_entry_creates_sheet_with_aspect_snapshot(): void
    {
        $penempatan = $this->placement($this->peserta('Ani'), -5, 5);

        $entry = $this->service->saveEntry($penempatan->id, $this->entry(-2, ['KEHADIRAN' => 'yes', 'PAKAIAN' => 'no'], ['result_notes' => 'Datang tepat waktu.']));

        $lembar = MagangLembarPemantauan::query()->where('penempatan_id', $penempatan->id)->firstOrFail();
        $this->assertSame(MagangPemantauanStatus::InProgress, $lembar->status);
        $this->assertSame($penempatan->peserta_id, $lembar->peserta_id);
        $this->assertCount(6, $lembar->aspects);
        $this->assertSame($this->ciA->id, $entry->ci_id);
        $this->assertSame($this->day(-2), $entry->monitoring_date->toDateString());

        $nilai = $entry->nilai()->get()->keyBy('aspect_code');
        $this->assertCount(6, $nilai);
        $this->assertSame('yes', $nilai['KEHADIRAN']->value);
        $this->assertSame('no', $nilai['PAKAIAN']->value);
        $this->assertNull($nilai['KEPATUHAN']->value);
        $this->assertSame('Pakaian', $nilai['PAKAIAN']->aspect_name);

        $this->assertSame(
            [MagangPemantauanEvent::SheetCreated, MagangPemantauanEvent::EntryCreated],
            MagangPemantauanHistory::query()->where('lembar_id', $lembar->id)->orderBy('occurred_at')->get()->pluck('event')->all(),
        );

        // Perubahan master tidak memengaruhi lembar yang sudah ada.
        MonitoringAspect::query()->where('code', 'PAKAIAN')->update(['name' => 'Seragam']);
        MonitoringAspect::query()->create(['code' => 'INISIATIF', 'name' => 'Inisiatif', 'assessment_type' => 'yes_no', 'sort_order' => 7, 'is_required' => true, 'is_active' => true]);

        $second = $this->service->saveEntry($penempatan->id, $this->entry(-1, self::ALL_YES));
        $this->assertSame('Pakaian', $second->nilai()->where('aspect_code', 'PAKAIAN')->value('aspect_name'));
        $this->assertSame(0, $second->nilai()->where('aspect_code', 'INISIATIF')->count());
        $this->assertSame('Pakaian', $nilai['PAKAIAN']->fresh()->aspect_name);
    }

    public function test_dates_must_fall_inside_the_period_and_resolve_to_the_right_placement(): void
    {
        $peserta = $this->peserta('Bayu');
        $p1 = $this->placement($peserta, -20, -11);
        $p2 = $this->placement($peserta, -10, 10, $this->roomB, $this->ciB, 2);

        $this->assertSame($p1->id, $this->service->resolvePlacementForDate($peserta->id, $this->day(-15), $this->admin)->id);
        $this->assertSame($p2->id, $this->service->resolvePlacementForDate($peserta->id, $this->day(-5), $this->admin)->id);
        $this->assertValidationError(fn () => $this->service->resolvePlacementForDate($peserta->id, $this->day(-30), $this->admin), 'monitoring_date', 'Tidak ada periode penempatan aktif');

        $this->assertValidationError(fn () => $this->service->saveEntry($p1->id, $this->entry(-5, self::ALL_YES)), 'monitoring_date', 'termasuk Periode 2 (Ruang Melati)');
        $this->assertValidationError(fn () => $this->service->saveEntry($p2->id, $this->entry(1, self::ALL_YES)), 'monitoring_date', 'tidak boleh melebihi hari ini');

        $this->service->saveEntry($p2->id, $this->entry(-3, self::ALL_YES));
        $this->assertValidationError(fn () => $this->service->saveEntry($p2->id, $this->entry(-3, self::ALL_YES)), 'monitoring_date', 'sudah dicatat');

        $this->service->saveEntry($p2->id, $this->entry(-2, self::ALL_YES));
        $this->assertSame(2, MagangPemantauanEntry::query()->count());
    }

    public function test_cancelled_placement_and_invalid_content_are_rejected(): void
    {
        $peserta = $this->peserta('Citra');
        $cancelled = $this->placement($peserta, -5, 5);
        $cancelled->update(['status' => MagangPenempatanStatus::Cancelled->value, 'cancelled_at' => now(), 'cancellation_reason' => 'Dipindah.']);

        $this->assertValidationError(fn () => $this->service->saveEntry($cancelled->id, $this->entry(-1, self::ALL_YES)), 'penempatan', 'sudah dibatalkan');
        $this->assertSame(0, MagangLembarPemantauan::query()->count());

        $penempatan = $this->placement($peserta, -4, 6, $this->roomB);
        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-1, [])), 'values', 'minimal satu aspek');
        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-1, ['KEHADIRAN' => 'maybe'])), 'values.KEHADIRAN', 'Pilih Ya atau Tidak');
        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-1, ['KEHADIRAN' => 'no'], ['needs_follow_up' => true])), 'follow_up', 'Tindak lanjut wajib diisi');

        // Transaksi gagal tidak meninggalkan lembar maupun entry.
        $this->assertSame(0, MagangLembarPemantauan::query()->count());
        $this->assertSame(0, MagangPemantauanEntry::query()->count());

        $entry = $this->service->saveEntry($penempatan->id, $this->entry(-1, ['KEHADIRAN' => 'no'], ['needs_follow_up' => true, 'follow_up' => 'Pembinaan kedisiplinan.']));
        $this->assertTrue($entry->needs_follow_up);
    }

    public function test_numeric_and_choice_aspects_are_validated_against_snapshot(): void
    {
        MonitoringAspect::query()->create(['code' => 'SKOR', 'name' => 'Skor Keterampilan', 'assessment_type' => 'numeric', 'min_score' => 0, 'max_score' => 100, 'sort_order' => 7, 'is_required' => false, 'is_active' => true]);
        MonitoringAspect::query()->create(['code' => 'SIKAP', 'name' => 'Sikap', 'assessment_type' => 'choice', 'options' => ['Baik', 'Cukup', 'Kurang'], 'sort_order' => 8, 'is_required' => false, 'is_active' => true]);

        $penempatan = $this->placement($this->peserta('Dewi'), -5, 5);

        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-1, ['SKOR' => '150'])), 'values.SKOR', 'antara 0 dan 100');
        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-1, ['SIKAP' => 'Luar biasa'])), 'values.SIKAP', 'Pilihan tidak valid');

        $entry = $this->service->saveEntry($penempatan->id, $this->entry(-1, ['SKOR' => '87.50', 'SIKAP' => 'Baik']));
        $values = $entry->nilai()->pluck('value', 'aspect_code');
        $this->assertSame('87.5', $values['SKOR']);
        $this->assertSame('Baik', $values['SIKAP']);
    }

    public function test_completion_requires_required_aspects_then_locks_the_sheet(): void
    {
        Event::fake([MagangPemantauanCompleted::class]);

        $penempatan = $this->placement($this->peserta('Eka'), -6, 4);
        $draft = $this->service->saveEntry($penempatan->id, $this->entry(-3, ['KEHADIRAN' => 'yes']));

        $this->assertValidationError(fn () => $this->service->completeSheet($penempatan->id), 'complete', 'aspek wajib Pakaian, Kepatuhan, Komunikasi, Respon dan Keaktifan belum diisi');

        // Simpan & Selesaikan yang gagal membatalkan seluruh penyimpanan (entry baru tidak tersimpan).
        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-2, self::ALL_YES), null, true), 'complete', 'Monitoring');
        $this->assertSame(1, MagangPemantauanEntry::query()->count());

        $this->service->saveEntry($penempatan->id, $this->entry(-3, self::ALL_YES), $draft->id);
        $this->assertSame(1, MagangPemantauanEntry::query()->count());
        $this->assertTrue(MagangPemantauanHistory::query()->where('event', MagangPemantauanEvent::EntryUpdated->value)->exists());

        $this->service->saveEntry($penempatan->id, $this->entry(-1, self::ALL_YES), null, true);

        $lembar = MagangLembarPemantauan::query()->firstOrFail();
        $this->assertSame(MagangPemantauanStatus::Completed, $lembar->status);
        $this->assertNotNull($lembar->completed_at);
        $this->assertSame($this->admin->id, $lembar->completed_by);
        Event::assertDispatched(MagangPemantauanCompleted::class, fn ($event) => $event->lembar->is($lembar));

        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(0, self::ALL_YES)), 'complete', 'sudah diselesaikan');
        $this->assertValidationError(fn () => $this->service->saveEntry($penempatan->id, $this->entry(-3, self::ALL_YES), $draft->id), 'complete', 'sudah diselesaikan');
        $this->assertValidationError(fn () => $this->service->completeSheet($penempatan->id), 'complete', 'sudah diselesaikan');
    }

    public function test_ci_user_only_sees_and_records_own_placements(): void
    {
        $ciUser = User::factory()->create(['is_active' => true]);
        $ciUser->givePermissionTo(['magang_monitoring.view', 'magang_monitoring.create', 'magang_monitoring.edit', 'magang_monitoring.complete']);
        $this->ciA->update(['user_id' => $ciUser->id]);

        $own = $this->placement($this->peserta('Fajar'), -5, 5);
        $other = $this->placement($this->peserta('Gita'), -5, 5, $this->roomB, $this->ciB);

        $this->actingAs($ciUser);

        $this->assertSame([$own->id], $this->service->list([], $ciUser)->pluck('id')->all());
        $this->assertSame(1, $this->service->summary($ciUser)['total']);
        $this->assertSame(2, $this->service->list([], $this->admin)->total());

        $this->service->saveEntry($own->id, $this->entry(-1, self::ALL_YES));
        $this->assertValidationError(fn () => $this->service->saveEntry($other->id, $this->entry(-1, self::ALL_YES)), 'penempatan', 'bukan Clinical Instructor');

        $this->get(route('magang.pemantauan.show', $own))->assertOk();
        $this->get(route('magang.pemantauan.show', $other))->assertForbidden();
    }

    public function test_livewire_pages_record_draft_and_complete(): void
    {
        $peserta = $this->peserta('Hana');
        $penempatan = $this->placement($peserta, -5, 5);

        Livewire::test(PemantauanIndex::class)
            ->assertOk()
            ->assertSee('Hana')
            ->assertSee('Belum Dinilai')
            ->call('openRecord')
            ->set('record_peserta_id', $peserta->id)
            ->set('record_date', $this->day(-2))
            ->call('goRecord')
            ->assertHasNoErrors()
            ->assertRedirect(route('magang.pemantauan.show', ['penempatan' => $penempatan->id, 'catat' => $this->day(-2)]));

        $component = Livewire::test(PemantauanShow::class, ['penempatan' => $penempatan])
            ->assertOk()
            ->assertSee('Ruang Mawar')
            ->assertSee('Ns. Andi')
            ->call('openCreate')
            ->assertSet('showForm', true)
            ->assertSet('monitoring_date', $this->day(0))
            ->set('values.KEHADIRAN', 'yes')
            ->set('values.PAKAIAN', 'no')
            ->set('needs_follow_up', true)
            ->call('saveDraft')
            ->assertHasErrors(['follow_up'])
            ->set('follow_up', 'Ingatkan aturan seragam.')
            ->set('result_notes', 'Seragam tidak lengkap.')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertSet('showForm', false)
            ->assertSee('Perlu Tindak Lanjut')
            ->assertSee('Ingatkan aturan seragam.');

        $entry = MagangPemantauanEntry::query()->firstOrFail();
        $this->assertSame(MagangPemantauanStatus::InProgress, $entry->lembar->status);

        $component->call('openComplete')
            ->call('complete')
            ->assertHasErrors(['complete']);

        $component->call('openEdit', $entry->id)
            ->assertSet('values.PAKAIAN', 'no')
            ->set('values', self::ALL_YES)
            ->call('saveAndComplete')
            ->assertHasNoErrors()
            ->assertSee('Pemantauan selesai');

        $this->assertSame(MagangPemantauanStatus::Completed, $entry->lembar->fresh()->status);

        Livewire::test(PemantauanShow::class, ['penempatan' => $penempatan])
            ->call('openCreate')
            ->assertSet('showForm', false);

        Livewire::test(PenempatanShow::class, ['peserta' => $peserta])
            ->assertSee('Lembar Pemantauan')
            ->assertSee('✓ Sudah dibuat')
            ->assertSee('1 kali')
            ->assertSee('Selesai');
    }

    public function test_aspect_master_validates_type_specific_fields(): void
    {
        Livewire::test(MonitoringAspectsIndex::class)
            ->assertOk()
            ->assertSee('KEHADIRAN')
            ->call('openCreate')
            ->set('code', 'sikap')
            ->set('name', 'Sikap')
            ->set('assessment_type', 'choice')
            ->set('options_text', 'Baik')
            ->call('save')
            ->assertHasErrors(['options'])
            ->set('options_text', "Baik\nCukup\nKurang")
            ->call('save')
            ->assertHasNoErrors();

        $aspect = MonitoringAspect::query()->where('code', 'SIKAP')->firstOrFail();
        $this->assertSame(['Baik', 'Cukup', 'Kurang'], $aspect->options);
        $this->assertNull($aspect->min_score);

        Livewire::test(MonitoringAspectsIndex::class)
            ->call('openCreate')
            ->set('code', 'KEHADIRAN')
            ->set('name', 'Duplikat')
            ->call('save')
            ->assertHasErrors(['code'])
            ->set('code', 'SKOR')
            ->set('assessment_type', 'numeric')
            ->set('min_score', '10')
            ->set('max_score', '5')
            ->call('save')
            ->assertHasErrors(['max_score']);
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, mixed>  $extra
     */
    protected function entry(int $offset, array $values, array $extra = []): MagangPemantauanEntryData
    {
        return MagangPemantauanEntryData::fromArray(array_merge([
            'monitoring_date' => $this->day($offset),
            'values' => $values,
        ], $extra));
    }

    protected function assertValidationError(callable $callback, string $key, string $message): void
    {
        try {
            $callback();
            $this->fail("Seharusnya gagal validasi pada [{$key}].");
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey($key, $errors, json_encode($errors));
            $this->assertStringContainsString($message, implode(' | ', $errors[$key]));
        }
    }

    protected function placement(MagangPeserta $peserta, int $start, int $end, ?HospitalUnit $room = null, ?ClinicalInstructor $ci = null, int $period = 1): MagangPenempatan
    {
        return MagangPenempatan::query()->create([
            'peserta_id' => $peserta->id,
            'period_number' => $period,
            'start_date' => $this->day($start),
            'end_date' => $this->day($end),
            'ruangan_id' => ($room ?? $this->roomA)->id,
            'ci_id' => ($ci ?? $this->ciA)->id,
            'status' => MagangPenempatanStatus::Scheduled->value,
        ]);
    }

    protected function day(int $offset): string
    {
        return Carbon::today()->addDays($offset)->toDateString();
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->syncRoles([$role]);

        return $user;
    }

    protected function peserta(string $name): MagangPeserta
    {
        $campus = Campus::query()->first() ?? Campus::factory()->create(['name' => 'Universitas Hasanuddin', 'is_active' => true]);
        $program = StudyProgram::query()->where('campus_id', $campus->id)->first()
            ?? StudyProgram::factory()->create(['campus_id' => $campus->id, 'name' => 'Keperawatan', 'is_active' => true]);
        $pengantar = ServiceRequirement::query()->internship()->where('code', 'SURAT_PENGANTAR_KAMPUS')->firstOrFail();

        $surat = app(MagangSuratMasukService::class)->save(
            null,
            MagangSuratMasukData::fromArray([
                'letter_number' => random_int(1000, 9999).'/UNIV/X/2026',
                'letter_date' => now()->subDays(3)->toDateString(),
                'received_date' => now()->subDay()->toDateString(),
                'campus_id' => $campus->id,
                'subject' => 'Permohonan Praktik Kerja Lapangan',
            ]),
            UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            [[
                'data' => MagangPesertaData::fromArray([
                    'full_name' => $name,
                    'nim' => 'C05'.random_int(1000000, 9999999),
                    'gender' => 'female',
                    'email' => strtolower($name).'@example.com',
                    'education_level_id' => $this->level->id,
                    'study_program_id' => $program->id,
                ]),
                'documents' => [
                    $pengantar->id => UploadedFile::fake()->create('pengantar.pdf', 50, 'application/pdf'),
                ],
            ]],
        );

        return $surat->load('peserta')->peserta->first();
    }
}
