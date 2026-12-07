<?php

namespace Tests\Feature\Magang;

use App\DTOs\Magang\MagangPemantauanEntryData;
use App\DTOs\Magang\MagangPenilaianAkhirData;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Events\Magang\MagangPenilaianAkhirFinalized;
use App\Livewire\Magang\Penilaian\Index as PenilaianIndex;
use App\Livewire\Magang\Penilaian\Show as PenilaianShow;
use App\Livewire\Magang\Peserta\Show as PesertaShow;
use App\Livewire\MasterData\AssessmentPredicates\Index as PredicatesIndex;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPenilaianAkhirHistory;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\AssessmentPredicate;
use App\Models\Master\Campus;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\EducationLevel;
use App\Models\Master\HospitalUnit;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Models\User;
use App\Services\Magang\MagangPemantauanService;
use App\Services\Magang\MagangPenilaianAkhirService;
use App\Services\Magang\MagangSuratMasukService;
use App\Services\Master\AssessmentPredicateService;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPenilaianAkhirEvent;
use App\Support\Enums\MagangPenilaianAkhirStatus;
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

class MagangPenilaianAkhirTest extends TestCase
{
    use RefreshDatabase;

    protected const ALL_YES = ['KEHADIRAN' => 'yes', 'PAKAIAN' => 'yes', 'KEPATUHAN' => 'yes', 'KOMUNIKASI' => 'yes', 'RESPON' => 'yes', 'KEAKTIFAN' => 'yes'];

    protected EducationLevel $level;

    protected HospitalUnit $roomA;

    protected HospitalUnit $roomB;

    protected ClinicalInstructor $ciA;

    protected ClinicalInstructor $ciB;

    protected MagangPemantauanService $pemantauan;

    protected MagangPenilaianAkhirService $service;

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

        $this->pemantauan = app(MagangPemantauanService::class);
        $this->service = app(MagangPenilaianAkhirService::class);
        $this->admin = $this->userWithRole('Admin Diklat');
        $this->actingAs($this->admin);
    }

    public function test_seeder_creates_permissions_and_predicates_without_ranges(): void
    {
        $predicates = AssessmentPredicate::query()->ordered()->get();

        $this->assertSame(['A', 'B+', 'B', 'C+', 'C', 'D'], $predicates->pluck('code')->all());
        $this->assertTrue($predicates->every(fn (AssessmentPredicate $p) => ! $p->hasRange() && $p->is_active));
        $this->assertFalse(app(AssessmentPredicateService::class)->hasConfiguredRanges());

        foreach (['view', 'create', 'edit', 'finalize'] as $ability) {
            $this->assertTrue($this->admin->hasEffectivePermission('magang_assessment.'.$ability), $ability);
        }
        $this->assertFalse($this->admin->hasEffectivePermission('magang_assessment.revision'));

        $direktur = $this->userWithRole('Direktur');
        $this->assertTrue($direktur->hasEffectivePermission('magang_assessment.view'));
        $this->assertFalse($direktur->hasEffectivePermission('magang_assessment.create'));

        $this->seed(MagangSeeder::class);
        $this->assertSame(6, AssessmentPredicate::query()->count());
    }

    public function test_readiness_checks_every_placement_period(): void
    {
        $peserta = $this->peserta('Ani');
        $p1 = $this->placement($peserta, -30, -16);
        $p2 = $this->placement($peserta, -15, -1, $this->roomB, $this->ciB, 2);

        $this->pemantauan->saveEntry($p1->id, $this->entry(-20, self::ALL_YES));
        $this->pemantauan->completeSheet($p1->id);
        $this->pemantauan->saveEntry($p2->id, $this->entry(-5, self::ALL_YES));

        $issues = $this->service->readinessIssues($this->service->find($peserta->id));
        $this->assertCount(1, $issues);
        $this->assertStringContainsString('Periode 2', $issues[0]);
        $this->assertStringContainsString('belum menyelesaikan lembar pemantauan', $issues[0]);
        $this->assertSame(MagangPenilaianAkhirStatus::NotReady, $this->service->statusFor($this->service->find($peserta->id)));

        $this->assertValidationError(
            fn () => $this->service->saveDraft($peserta->id, $this->data()),
            'penilaian',
            'Peserta belum siap dinilai.',
        );
        $this->assertSame(0, MagangPenilaianAkhir::query()->count());

        $this->pemantauan->completeSheet($p2->id);
        $this->assertSame([], $this->service->readinessIssues($this->service->find($peserta->id)));
        $this->assertSame(MagangPenilaianAkhirStatus::Ready, $this->service->statusFor($this->service->find($peserta->id)));

        // Periode berikutnya yang belum berakhir membuat peserta kembali belum siap.
        $p3 = $this->placement($peserta, 1, 10, $this->roomA, $this->ciA, 3);
        $issues = $this->service->readinessIssues($this->service->find($peserta->id));
        $this->assertStringContainsString('Periode 3', implode(' ', $issues));
        $this->assertStringContainsString('belum berakhir', implode(' ', $issues));

        // Periode yang dibatalkan tidak diperhitungkan.
        $p3->update(['status' => MagangPenempatanStatus::Cancelled->value]);
        $this->assertSame([], $this->service->readinessIssues($this->service->find($peserta->id)));

        config(['diklat.magang.final_assessment.require_period_ended' => false]);
        $p4 = $this->placement($peserta, 1, 10, $this->roomA, $this->ciA, 4);
        $issues = $this->service->readinessIssues($this->service->find($peserta->id));
        $this->assertSame(['Periode 4 ('.$p4->dateRange().') belum memiliki lembar pemantauan.'], $issues);
    }

    public function test_recap_keeps_every_monitoring_per_period_and_ci(): void
    {
        $peserta = $this->readyPeserta('Bayu');

        $recap = $this->service->recap($this->service->find($peserta->id));

        $this->assertSame(array_keys(self::ALL_YES), collect($recap['aspects'])->pluck('code')->all());
        $this->assertSame(['periods' => 2, 'completed_sheets' => 2, 'monitoring' => 3, 'follow_ups' => 1], $recap['totals']);

        [$first, $second] = $recap['periods'];
        $this->assertSame(2, $first['entries_count']);
        $this->assertSame(['label' => 'Ya 1 · Tidak 1', 'tone' => 'warning', 'detail' => 'Ya 1, Tidak 1 dari 2 monitoring'], $first['cells']['PAKAIAN']);
        $this->assertSame('Ya', $first['cells']['KEHADIRAN']['label']);
        $this->assertSame('Ya', $second['cells']['PAKAIAN']['label']);
        $this->assertSame('Ingatkan aturan seragam.', $first['follow_ups'][0]['text']);
        $this->assertSame('Datang tepat waktu.', $first['notes'][0]['text']);

        $ci = collect($recap['ci'])->keyBy('name');
        $this->assertSame(2, $ci['Ns. Andi']['monitoring']);
        $this->assertSame(15, $ci['Ns. Andi']['days']);
        $this->assertSame(['Periode 2 · Ruang Melati'], $ci['Ns. Budi']['periods']);

        $this->assertSame(
            "Periode 1: Ingatkan aturan seragam.\nPeriode 2: Tidak ada tindak lanjut.",
            $this->service->suggestedFollowUpSummary($recap),
        );
    }

    public function test_draft_finalize_lock_and_history(): void
    {
        Event::fake([MagangPenilaianAkhirFinalized::class]);
        $peserta = $this->readyPeserta('Citra');

        $penilaian = $this->service->saveDraft($peserta->id, $this->data(['final_notes' => null]));
        $this->assertSame(MagangPenilaianAkhirStatus::InProgress, $penilaian->status);
        $this->assertSame(MagangPenilaianAkhirStatus::InProgress, $this->service->statusFor($this->service->find($peserta->id)));

        $this->assertValidationError(
            fn () => $this->service->finalize($peserta->id, $this->data(['final_notes' => null])),
            'finalize',
            'Catatan penilaian akhir wajib diisi.',
        );
        $this->assertSame(MagangPenilaianAkhirStatus::InProgress, $penilaian->fresh()->status);

        $this->service->saveDraft($peserta->id, $this->data(['final_notes' => 'Disiplin dan komunikatif.']));
        $final = $this->service->finalize($peserta->id, $this->data(['final_notes' => 'Disiplin dan komunikatif.']));

        $final->refresh();
        $this->assertSame(MagangPenilaianAkhirStatus::Completed, $final->status);
        $this->assertSame($this->admin->id, $final->finalized_by);
        $this->assertNotNull($final->finalized_at);
        $this->assertNull($final->final_score);
        $this->assertSame(3, $final->summary_snapshot['totals']['monitoring']);
        $this->assertCount(2, $final->summary_snapshot['periods']);
        $this->assertSame('Ya 1 · Tidak 1', $final->summary_snapshot['periods'][0]['aspects']['PAKAIAN']);
        $this->assertTrue($peserta->fresh()->hasCompletedFinalAssessment());
        Event::assertDispatched(MagangPenilaianAkhirFinalized::class, fn ($e) => $e->penilaian->is($final));

        $histories = MagangPenilaianAkhirHistory::query()->where('penilaian_id', $final->id)->orderBy('occurred_at')->get();
        $this->assertSame(
            [MagangPenilaianAkhirEvent::Created, MagangPenilaianAkhirEvent::DraftSaved, MagangPenilaianAkhirEvent::Finalized],
            $histories->pluck('event')->all(),
        );
        $this->assertSame(['from' => '—', 'to' => 'Disiplin dan komunikatif.'], $histories[1]->changes['Catatan akhir']);
        $this->assertStringContainsString('tanpa nilai/predikat', $histories[2]->notes);

        $this->assertValidationError(fn () => $this->service->saveDraft($peserta->id, $this->data()), 'penilaian', 'sudah difinalisasi dan terkunci');

        // Monitoring tidak diubah oleh penilaian akhir.
        $this->assertSame(2, MagangLembarPemantauan::query()->where('peserta_id', $peserta->id)->where('status', 'completed')->count());
    }

    public function test_failed_finalize_of_new_assessment_rolls_back(): void
    {
        $peserta = $this->readyPeserta('Dewi');

        $this->assertValidationError(
            fn () => $this->service->finalize($peserta->id, $this->data(['method' => 'numeric', 'final_score' => null])),
            'finalize',
            'Nilai akhir wajib diisi untuk metode',
        );

        $this->assertSame(0, MagangPenilaianAkhir::query()->count());
        $this->assertSame(0, MagangPenilaianAkhirHistory::query()->count());
    }

    public function test_methods_and_configurable_predicate_ranges(): void
    {
        $peserta = $this->readyPeserta('Eka');
        $b = AssessmentPredicate::query()->where('code', 'B')->firstOrFail();

        // Tanpa rentang: predikat dipilih petugas, tidak ada predikat otomatis.
        $penilaian = $this->service->saveDraft($peserta->id, $this->data(['method' => 'numeric', 'final_score' => '85']));
        $this->assertSame(85.0, $penilaian->final_score);
        $this->assertNull($penilaian->predikat_id);

        $penilaian = $this->service->saveDraft($peserta->id, $this->data(['method' => 'predicate', 'final_score' => '85']));
        $this->assertSame(85.0, $penilaian->final_score);
        $this->assertNull($penilaian->predikat_id);
        $this->assertValidationError(fn () => $this->service->finalize($peserta->id, $this->data(['method' => 'predicate'])), 'finalize', 'Predikat wajib dipilih');

        $penilaian = $this->service->saveDraft($peserta->id, $this->data(['method' => 'yes_no', 'final_score' => '90', 'predikat_id' => $b->id]));
        $this->assertNull($penilaian->final_score);
        $this->assertNull($penilaian->predikat_id);

        // Rentang dikonfigurasi lewat master, bukan source code.
        $predicates = app(AssessmentPredicateService::class);
        $predicates->update($b->id, ['code' => 'B', 'name' => 'Baik', 'min_score' => '80', 'max_score' => '89.99', 'is_active' => true, 'sort_order' => 3]);
        $a = AssessmentPredicate::query()->where('code', 'A')->firstOrFail();

        try {
            $predicates->update($a->id, ['code' => 'A', 'name' => 'A', 'min_score' => '85', 'max_score' => '100', 'is_active' => true, 'sort_order' => 1]);
            $this->fail('Rentang tumpang tindih seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('bertumpang tindih dengan predikat B', $e->errors()['min_score'][0]);
        }

        $predicates->update($a->id, ['code' => 'A', 'name' => 'Sangat Baik', 'min_score' => '90', 'max_score' => '100', 'is_active' => true, 'sort_order' => 1]);
        $this->assertTrue($predicates->hasConfiguredRanges());

        $penilaian = $this->service->saveDraft($peserta->id, $this->data(['method' => 'numeric', 'final_score' => '85', 'predikat_id' => $a->id]));
        $this->assertSame('B', $penilaian->predikat_code);
        $this->assertSame('Baik', $penilaian->predikat_name);

        $this->assertValidationError(
            fn () => $this->service->finalize($peserta->id, $this->data(['method' => 'numeric', 'final_score' => '50'])),
            'finalize',
            'Predikat untuk nilai 50 tidak dapat ditentukan',
        );

        $final = $this->service->finalize($peserta->id, $this->data(['method' => 'numeric', 'final_score' => '85']));
        $this->assertSame('B (85)', $final->resultLabel());
        $this->assertStringContainsString(
            'Hasil: B (85)',
            MagangPenilaianAkhirHistory::query()->where('event', MagangPenilaianAkhirEvent::Finalized->value)->value('notes'),
        );

        // Perubahan master setelah finalisasi tidak mengubah hasil tersimpan.
        $b->update(['name' => 'Bagus']);
        $this->assertSame('Baik', $final->fresh()->predikat_name);
    }

    public function test_revision_requires_special_permission(): void
    {
        $peserta = $this->readyPeserta('Fajar');
        $this->service->finalize($peserta->id, $this->data(['method' => 'manual', 'final_score' => '88', 'predikat_id' => AssessmentPredicate::query()->where('code', 'B+')->value('id')]));

        $this->assertValidationError(fn () => $this->service->openRevision($peserta->id, 'Salah input nilai akhir.'), 'reason', 'tidak memiliki izin');

        $this->actingAs($this->userWithRole('Super Admin'));
        $penilaian = $this->service->openRevision($peserta->id, 'Salah input nilai akhir.');

        $this->assertSame(MagangPenilaianAkhirStatus::InProgress, $penilaian->status);
        $this->assertSame(1, $penilaian->revision_count);
        $this->assertNull($penilaian->finalized_at);
        $history = MagangPenilaianAkhirHistory::query()->where('event', MagangPenilaianAkhirEvent::RevisionOpened->value)->firstOrFail();
        $this->assertSame('Revisi ke-1', $history->subject);
        $this->assertStringContainsString('Hasil sebelumnya: B+ (88)', $history->notes);

        $this->assertValidationError(fn () => $this->service->openRevision($peserta->id, 'Lagi.'), 'reason', 'sudah difinalisasi');

        $this->service->finalize($peserta->id, $this->data(['method' => 'manual', 'final_score' => '86', 'predikat_id' => AssessmentPredicate::query()->where('code', 'B+')->value('id')]));
        $this->assertSame('B+ (86)', MagangPenilaianAkhir::query()->firstOrFail()->resultLabel());
    }

    public function test_livewire_index_show_and_peserta_progress(): void
    {
        $ready = $this->readyPeserta('Gita');
        $waiting = $this->peserta('Hadi');
        $placement = $this->placement($waiting, -10, 5);
        $this->pemantauan->saveEntry($placement->id, $this->entry(-3, self::ALL_YES));

        Livewire::test(PenilaianIndex::class)
            ->assertOk()
            ->assertSee('Gita')
            ->assertSee('Hadi')
            ->call('setStatus', 'ready')
            ->assertSee('Gita')
            ->assertDontSee('Hadi')
            ->call('setStatus', 'not_ready')
            ->assertSee('Hadi')
            ->assertDontSee('Gita');

        Livewire::test(PenilaianShow::class, ['peserta' => $waiting->id])
            ->assertOk()
            ->assertSee('Belum siap dinilai')
            ->assertSee('Penilaian belum dapat dimulai')
            ->call('saveDraft')
            ->assertHasErrors(['penilaian']);
        $this->assertSame(0, MagangPenilaianAkhir::query()->count());

        $component = Livewire::test(PenilaianShow::class, ['peserta' => $ready->id])
            ->assertOk()
            ->assertSee('Ruang Melati')
            ->assertSee('Ns. Budi')
            ->assertSee('Ya 1 · Tidak 1')
            ->assertSee('Ingatkan aturan seragam.')
            ->assertSet('follow_up_summary', "Periode 1: Ingatkan aturan seragam.\nPeriode 2: Tidak ada tindak lanjut.")
            ->call('openMonitoring')
            ->assertSet('showForm', true)
            ->assertSee('Datang tepat waktu.')
            ->call('closePanels')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertSee('Dalam Proses')
            ->call('openFinalize')
            ->assertSet('showFinalize', true)
            ->call('finalize')
            ->assertHasErrors(['finalize'])
            ->set('final_notes', 'Peserta menunjukkan kedisiplinan yang baik.')
            ->call('finalize')
            ->assertHasNoErrors()
            ->assertSee('Peserta telah menyelesaikan penilaian akhir.')
            ->assertDontSee('Finalisasi Penilaian');

        $this->assertSame(MagangPenilaianAkhirStatus::Completed, MagangPenilaianAkhir::query()->firstOrFail()->status);
        $component->call('openRevision')->assertForbidden();

        Livewire::test(PesertaShow::class, ['peserta' => $ready->id])
            ->assertSee('Progres Proses Magang')
            ->assertSee('Peserta telah menyelesaikan penilaian akhir.');

        $this->actingAs($this->userWithRole('Direktur'));
        Livewire::test(PenilaianShow::class, ['peserta' => $ready->id])
            ->assertOk()
            ->assertDontSee('Ajukan Revisi');

        $this->actingAs($this->userWithRole('Super Admin'));
        Livewire::test(PenilaianShow::class, ['peserta' => $ready->id])
            ->assertSee('Ajukan Revisi')
            ->call('openRevision')
            ->set('revision_reason', 'Salah')
            ->call('submitRevision')
            ->assertHasErrors(['reason'])
            ->set('revision_reason', 'Catatan akhir perlu dilengkapi.')
            ->call('submitRevision')
            ->assertHasNoErrors()
            ->assertSee('Revisi ke-1')
            ->assertSee('Finalisasi Penilaian');

        $this->assertSame(MagangPenilaianAkhirStatus::InProgress, MagangPenilaianAkhir::query()->firstOrFail()->status);
    }

    public function test_predicate_master_page_validates_ranges(): void
    {
        Livewire::actingAs($this->userWithRole('Super Admin'));

        Livewire::test(PredicatesIndex::class)
            ->assertOk()
            ->assertSee('B+')
            ->call('openCreate')
            ->set('code', 'e')
            ->set('name', 'Kurang')
            ->set('min_score', '50')
            ->call('save')
            ->assertHasErrors(['max_score'])
            ->set('max_score', '40')
            ->call('save')
            ->assertHasErrors(['max_score'])
            ->set('max_score', '59.99')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('50 – 59,99', AssessmentPredicate::query()->where('code', 'E')->firstOrFail()->rangeLabel());
    }

    /**
     * Peserta dengan dua periode yang sudah berakhir dan lembar pemantauan selesai.
     */
    protected function readyPeserta(string $name): MagangPeserta
    {
        $peserta = $this->peserta($name);
        $p1 = $this->placement($peserta, -30, -16);
        $p2 = $this->placement($peserta, -15, -1, $this->roomB, $this->ciB, 2);

        $this->pemantauan->saveEntry($p1->id, $this->entry(-20, self::ALL_YES, ['result_notes' => 'Datang tepat waktu.']));
        $this->pemantauan->saveEntry($p1->id, $this->entry(-18, ['PAKAIAN' => 'no'] + self::ALL_YES, ['needs_follow_up' => true, 'follow_up' => 'Ingatkan aturan seragam.']));
        $this->pemantauan->completeSheet($p1->id);
        $this->pemantauan->saveEntry($p2->id, $this->entry(-5, self::ALL_YES));
        $this->pemantauan->completeSheet($p2->id);

        return $peserta;
    }

    protected function data(array $overrides = []): MagangPenilaianAkhirData
    {
        return MagangPenilaianAkhirData::fromArray(array_merge([
            'method' => 'yes_no',
            'final_notes' => 'Peserta disiplin.',
        ], $overrides));
    }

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
