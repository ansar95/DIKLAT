<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangPenilaianAkhirRepositoryInterface;
use App\DTOs\Magang\MagangPenilaianAkhirData;
use App\Events\Magang\MagangPenilaianAkhirFinalized;
use App\Models\Magang\MagangPemantauanEntry;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\AssessmentPredicate;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Services\Master\AssessmentPredicateService;
use App\Support\Enums\MagangAssessmentMethod;
use App\Support\Enums\MagangPemantauanStatus;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPenilaianAkhirEvent;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangSeminarStatus;
use App\Support\Enums\MagangTagihanStatus;
use App\Support\Enums\MonitoringAssessmentType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Penilaian Akhir Magang: rekap seluruh periode penempatan → lembar pemantauan → monitoring milik peserta.
 * Data monitoring hanya dibaca (tidak diubah atau disalin); tidak ada rumus nilai bawaan — metode penilaian
 * hanya menentukan field yang wajib diisi petugas.
 */
class MagangPenilaianAkhirService extends BaseService
{
    use RunsAfterCommit;

    public function __construct(
        protected MagangPenilaianAkhirRepositoryInterface $repository,
        protected MagangPemantauanService $pemantauan,
        protected AssessmentPredicateService $predicates,
        protected MagangPenilaianAkhirHistoryRecorder $history,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params): LengthAwarePaginator
    {
        return $this->repository->paginatePeserta($params);
    }

    /**
     * @return array{total: int, not_ready: int, ready: int, in_progress: int, completed: int}
     */
    public function summary(): array
    {
        return $this->repository->summary();
    }

    public function find(string $pesertaId): MagangPeserta
    {
        return $this->repository->findDetailed($pesertaId);
    }

    public function studyProgramOptions(): Collection
    {
        return $this->repository->studyProgramOptions();
    }

    /**
     * Kekurangan yang membuat peserta belum siap dinilai (kosong = siap). Memeriksa seluruh periode valid,
     * bukan hanya periode aktif. $deep juga memeriksa ulang isi monitoring (membutuhkan entries.nilai).
     *
     * @return list<string>
     */
    public function readinessIssues(MagangPeserta $peserta, bool $deep = true): array
    {
        $valid = $peserta->penempatan->reject(fn (MagangPenempatan $p) => $p->isCancelled());

        if ($valid->isEmpty()) {
            return ['Peserta belum memiliki periode penempatan.'];
        }

        $requireEnded = (bool) config('diklat.magang.final_assessment.require_period_ended', true);
        $today = Carbon::today();
        $issues = [];

        foreach ($valid as $penempatan) {
            $label = $penempatan->periodLabel().' ('.$penempatan->dateRange().')';
            $lembar = $penempatan->lembarPemantauan;

            if ($requireEnded && $penempatan->end_date->gte($today)) {
                $issues[] = $label.' belum berakhir; periode berakhir '.$penempatan->end_date->translatedFormat('d F Y').'.';
            }

            if ($lembar === null) {
                $issues[] = $label.' belum memiliki lembar pemantauan.';
            } elseif (! $lembar->isCompleted()) {
                $issues[] = $label.' belum menyelesaikan lembar pemantauan (status: '.$lembar->status->label().').';
            } elseif ($deep) {
                foreach ($this->pemantauan->completionIssues($lembar) as $issue) {
                    $issues[] = $penempatan->periodLabel().' — '.$issue;
                }
            }
        }

        return $issues;
    }

    public function statusFor(MagangPeserta $peserta, ?array $issues = null): MagangPenilaianAkhirStatus
    {
        if ($peserta->penilaianAkhir) {
            return $peserta->penilaianAkhir->status;
        }

        return ($issues ?? $this->readinessIssues($peserta, false)) === []
            ? MagangPenilaianAkhirStatus::Ready
            : MagangPenilaianAkhirStatus::NotReady;
    }

    /**
     * Rekap seluruh periode: ringkasan periode, rekap aspek per periode, rekap CI, catatan, dan tindak lanjut.
     * Membutuhkan relasi dari repository::findDetailed().
     *
     * @return array{periods: list<array<string, mixed>>, aspects: list<array{code: string, name: string, type: MonitoringAssessmentType}>, ci: list<array<string, mixed>>, totals: array<string, int>}
     */
    public function recap(MagangPeserta $peserta): array
    {
        $aspects = [];
        $periods = [];

        foreach ($peserta->penempatan as $penempatan) {
            if ($penempatan->isCancelled()) {
                continue;
            }

            foreach ($penempatan->lembarPemantauan?->aspectDefinitions() ?? [] as $aspect) {
                $aspects[$aspect['code']] ??= ['code' => $aspect['code'], 'name' => $aspect['name'], 'type' => $aspect['type'], 'sort_order' => $aspect['sort_order']];
            }
        }

        $aspects = collect($aspects)->sortBy('sort_order')->map(fn (array $a) => collect($a)->except('sort_order')->all())->values()->all();

        foreach ($peserta->penempatan as $penempatan) {
            $lembar = $penempatan->lembarPemantauan;
            $entries = $lembar?->entries ?? collect();
            $definitions = $lembar?->aspectDefinitions()->keyBy('code') ?? collect();

            $periods[] = [
                'key' => $penempatan->id,
                'penempatan' => $penempatan,
                'lembar' => $lembar,
                'cancelled' => $penempatan->isCancelled(),
                'state' => $penempatan->effectiveStatus(),
                'sheet_status' => $lembar?->status ?? MagangPemantauanStatus::NotAssessed,
                'entries' => $entries,
                'entries_count' => $entries->count(),
                'assessed_aspects' => $definitions->pluck('name')->values()->all(),
                'cells' => collect($aspects)->mapWithKeys(fn (array $aspect) => [
                    $aspect['code'] => $definitions->has($aspect['code'])
                        ? $this->aspectCell($definitions->get($aspect['code'])['type'], $entries, $aspect['code'])
                        : ['label' => '—', 'tone' => 'gray', 'detail' => 'Tidak dinilai pada periode ini'],
                ])->all(),
                'notes' => $entries->filter(fn (MagangPemantauanEntry $e) => filled($e->result_notes))
                    ->map(fn (MagangPemantauanEntry $e) => ['date' => $e->monitoring_date, 'text' => $e->result_notes])->values()->all(),
                'follow_ups' => $entries->filter(fn (MagangPemantauanEntry $e) => filled($e->follow_up))
                    ->map(fn (MagangPemantauanEntry $e) => ['date' => $e->monitoring_date, 'text' => $e->follow_up, 'flagged' => $e->needs_follow_up])->values()->all(),
            ];
        }

        $valid = collect($periods)->where('cancelled', false);

        return [
            'periods' => $periods,
            'aspects' => $aspects,
            'ci' => $this->ciRecap($valid),
            'totals' => [
                'periods' => $valid->count(),
                'completed_sheets' => $valid->filter(fn (array $p) => $p['sheet_status'] === MagangPemantauanStatus::Completed)->count(),
                'monitoring' => $valid->sum('entries_count'),
                'follow_ups' => $valid->sum(fn (array $p) => count($p['follow_ups'])),
            ],
        ];
    }

    /**
     * Ringkasan tindak lanjut faktual per periode sebagai bahan isian awal (tanpa kesimpulan otomatis).
     *
     * @param  array{periods: list<array<string, mixed>>}  $recap
     */
    public function suggestedFollowUpSummary(array $recap): string
    {
        return collect($recap['periods'])
            ->where('cancelled', false)
            ->map(function (array $period) {
                $label = $period['penempatan']->periodLabel();

                if ($period['follow_ups'] === []) {
                    return $label.': Tidak ada tindak lanjut.';
                }

                return $label.': '.collect($period['follow_ups'])->pluck('text')->unique()->join('; ');
            })
            ->join("\n");
    }

    public function saveDraft(string $pesertaId, MagangPenilaianAkhirData $data): MagangPenilaianAkhir
    {
        return $this->persist($pesertaId, $data, false);
    }

    /**
     * Simpan dan finalisasi dalam satu transaksi: gagal validasi finalisasi membatalkan seluruh penyimpanan,
     * sehingga status tidak pernah berubah menjadi Selesai tanpa hasil final yang lengkap.
     */
    public function finalize(string $pesertaId, MagangPenilaianAkhirData $data): MagangPenilaianAkhir
    {
        return $this->persist($pesertaId, $data, true);
    }

    public function openRevision(string $pesertaId, string $reason): MagangPenilaianAkhir
    {
        return $this->transaction(function () use ($pesertaId, $reason) {
            $this->repository->lockPeserta($pesertaId);
            $penilaian = $this->repository->lockPenilaian($pesertaId);

            if ($penilaian === null || ! $penilaian->isFinal()) {
                throw ValidationException::withMessages(['reason' => 'Revisi hanya dapat dibuka untuk penilaian akhir yang sudah difinalisasi.']);
            }

            $this->assertPermission('magang_assessment.revision', 'membuka revisi penilaian akhir', 'reason');

            if (blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Alasan revisi wajib diisi.']);
            }

            $penilaian->loadMissing('finalizer');
            $previous = 'Hasil sebelumnya: '.$penilaian->resultLabel()
                .', difinalisasi '.$penilaian->finalized_at?->translatedFormat('d F Y H:i')
                .' oleh '.($penilaian->finalizer?->name ?? 'Sistem').'.';

            $penilaian->update([
                'status' => MagangPenilaianAkhirStatus::InProgress->value,
                'revision_count' => $penilaian->revision_count + 1,
                'finalized_at' => null,
                'finalized_by' => null,
                'updated_by' => Auth::id(),
            ]);

            $this->history->record(
                $penilaian,
                MagangPenilaianAkhirEvent::RevisionOpened,
                'Revisi ke-'.$penilaian->revision_count,
                'Alasan: '.trim($reason).' '.$previous,
                ['Status' => ['from' => MagangPenilaianAkhirStatus::Completed->label(), 'to' => MagangPenilaianAkhirStatus::InProgress->label()]],
            );

            return $penilaian;
        }, 'Magang final assessment revision opened', ['peserta_id' => $pesertaId]);
    }

    /**
     * Kekurangan yang menghalangi finalisasi (kosong = boleh difinalisasi).
     *
     * @return list<string>
     */
    public function finalizationIssues(MagangPeserta $peserta, MagangPenilaianAkhir $penilaian): array
    {
        $issues = $this->readinessIssues($peserta);
        $method = $penilaian->method;

        if ($method->requiresScore() && $penilaian->final_score === null) {
            $issues[] = 'Nilai akhir wajib diisi untuk metode '.$method->label().'.';
        }

        if ($method === MagangAssessmentMethod::Numeric && $penilaian->final_score !== null
            && $penilaian->predikat_id === null && $this->predicates->hasConfiguredRanges()) {
            $issues[] = 'Predikat untuk nilai '.$penilaian->scoreLabel().' tidak dapat ditentukan: tidak ada rentang predikat aktif yang mencakup nilai tersebut. Periksa Master Predikat.';
        }

        if ($method->requiresPredicate() && $penilaian->predikat_id === null) {
            $issues[] = 'Predikat wajib dipilih untuk metode '.$method->label().'.';
        }

        if ((bool) config('diklat.magang.final_assessment.require_final_notes', true) && blank($penilaian->final_notes)) {
            $issues[] = 'Catatan penilaian akhir wajib diisi.';
        }

        return $issues;
    }

    /**
     * Pratinjau kekurangan finalisasi dari isian form yang belum disimpan.
     *
     * @return list<string>
     */
    public function previewFinalizationIssues(MagangPeserta $peserta, MagangPenilaianAkhirData $data): array
    {
        try {
            $draft = new MagangPenilaianAkhir($this->resolveAttributes($data) + ['peserta_id' => $peserta->id]);
        } catch (ValidationException $e) {
            return collect($e->errors())->flatten()->values()->all();
        }

        return $this->finalizationIssues($peserta, $draft);
    }

    /**
     * Predikat yang akan dipakai untuk isian form saat ini (otomatis dari rentang atau pilihan petugas).
     */
    public function previewPredicate(MagangPenilaianAkhirData $data): ?AssessmentPredicate
    {
        try {
            $attributes = $this->resolveAttributes($data);
        } catch (ValidationException) {
            return null;
        }

        return $attributes['predikat_id'] ? AssessmentPredicate::query()->find($attributes['predikat_id']) : null;
    }

    public function hasPredicateRanges(): bool
    {
        return $this->predicates->hasConfiguredRanges();
    }

    /**
     * @return Collection<int, AssessmentPredicate>
     */
    public function predicateOptions(): Collection
    {
        return $this->predicates->activeOptions();
    }

    /**
     * Ringkasan proses magang peserta (hanya ringkasan; workflow tiap tahap tetap di modulnya masing-masing).
     * Membutuhkan relasi tagihanAktif, penempatan.lembarPemantauan, dan penilaianAkhir.
     *
     * @return list<array{label: string, status: string, state: string}>
     */
    public function stageProgress(MagangPeserta $peserta): array
    {
        $tagihan = $peserta->tagihanAktif;
        $valid = $peserta->penempatan->reject(fn (MagangPenempatan $p) => $p->isCancelled());
        $completedSheets = $valid->filter(fn (MagangPenempatan $p) => $p->lembarPemantauan?->isCompleted() === true)->count();
        $anySheet = $valid->contains(fn (MagangPenempatan $p) => $p->lembarPemantauan !== null);
        $allEnded = $valid->isNotEmpty() && $valid->every(fn (MagangPenempatan $p) => $p->effectiveStatus() === MagangPenempatanStatus::Completed);
        $final = $this->statusFor($peserta);

        $stages = [
            [
                'label' => 'Verifikasi',
                'status' => $peserta->status === MagangPesertaStatus::Verified ? 'Selesai' : ($peserta->status?->label() ?? '—'),
                'state' => match ($peserta->status) {
                    MagangPesertaStatus::Verified => 'done',
                    MagangPesertaStatus::Rejected => 'failed',
                    default => 'current',
                },
            ],
            [
                'label' => 'Pembayaran',
                'status' => $tagihan ? ($tagihan->status === MagangTagihanStatus::Paid ? 'Lunas' : $tagihan->status->label()) : 'Belum ada tagihan',
                'state' => match (true) {
                    $tagihan?->status === MagangTagihanStatus::Paid => 'done',
                    $tagihan !== null => 'current',
                    default => 'pending',
                },
            ],
            [
                'label' => 'Orientasi',
                'status' => $peserta->isOrientationCompleted() ? 'Selesai' : $peserta->orientationStatus()->label(),
                'state' => $peserta->isOrientationCompleted() ? 'done' : ($peserta->isReadyForOrientation() ? 'current' : 'pending'),
            ],
            [
                'label' => 'Penempatan',
                'status' => match (true) {
                    $valid->isEmpty() => 'Belum ditempatkan',
                    $allEnded => 'Selesai',
                    default => 'Berjalan · '.$valid->count().' periode',
                },
                'state' => match (true) {
                    $valid->isEmpty() => 'pending',
                    $allEnded => 'done',
                    default => 'current',
                },
            ],
            [
                'label' => 'Pemantauan',
                'status' => match (true) {
                    $valid->isNotEmpty() && $completedSheets === $valid->count() => 'Selesai',
                    $anySheet => $completedSheets.'/'.$valid->count().' lembar selesai',
                    default => 'Belum dimulai',
                },
                'state' => match (true) {
                    $valid->isNotEmpty() && $completedSheets === $valid->count() => 'done',
                    $anySheet => 'current',
                    default => 'pending',
                },
            ],
            [
                'label' => 'Penilaian Akhir',
                'status' => $final->label(),
                'state' => match ($final) {
                    MagangPenilaianAkhirStatus::Completed => 'done',
                    MagangPenilaianAkhirStatus::NotReady => 'pending',
                    default => 'current',
                },
            ],
        ];

        if ($peserta->relationLoaded('seminarAktif')) {
            $seminar = $peserta->seminarAktif;
            $isFinal = $final === MagangPenilaianAkhirStatus::Completed;

            $stages[] = [
                'label' => 'Seminar (Opsional)',
                'status' => $seminar?->status->label() ?? ($isFinal ? 'Belum memilih' : 'Menunggu penilaian akhir'),
                'state' => match (true) {
                    $seminar?->status->isFinishedForCompletion() === true => 'done',
                    $seminar?->status === MagangSeminarStatus::Rejected => 'failed',
                    $isFinal => 'current',
                    default => 'pending',
                },
            ];
        }

        return $stages;
    }

    /**
     * Data siap pakai untuk modul berikutnya (Seminar / Surat Keterangan Selesai). Membutuhkan relasi findDetailed().
     *
     * @return array<string, mixed>
     */
    public function nextStageData(MagangPeserta $peserta): array
    {
        $penilaian = $peserta->penilaianAkhir;
        $valid = $peserta->penempatan->reject(fn (MagangPenempatan $p) => $p->isCancelled())->values();

        return [
            'nama' => $peserta->full_name,
            'nomor_registrasi' => $peserta->registration_number,
            'nim' => $peserta->nim,
            'institusi' => $peserta->suratMasuk?->campus?->name,
            'program_studi' => $peserta->studyProgram?->name,
            'masa_magang' => $peserta->internshipPeriodLabel(),
            'periode' => $valid->map(fn (MagangPenempatan $p) => [
                'periode' => $p->periodLabel(),
                'tanggal' => $p->dateRange(),
                'ruangan' => $p->ruangan?->name,
                'ci' => $p->ci?->name,
            ])->all(),
            'status_penilaian' => $this->statusFor($peserta)->label(),
            'final' => $penilaian?->isFinal() === true,
            'metode' => $penilaian?->method?->label(),
            'nilai_akhir' => $penilaian?->final_score,
            'predikat' => $penilaian?->predikat_code,
            'tanggal_selesai' => $peserta->internship_end_date ?? $valid->max('end_date'),
            'tanggal_finalisasi' => $penilaian?->finalized_at,
        ];
    }

    protected function persist(string $pesertaId, MagangPenilaianAkhirData $data, bool $finalize): MagangPenilaianAkhir
    {
        return $this->transaction(function () use ($pesertaId, $data, $finalize) {
            $this->repository->lockPeserta($pesertaId);
            $penilaian = $this->repository->lockPenilaian($pesertaId);

            if ($penilaian?->isFinal()) {
                throw ValidationException::withMessages([
                    'penilaian' => 'Penilaian akhir sudah difinalisasi dan terkunci. Gunakan Ajukan Revisi untuk melakukan perubahan.',
                ]);
            }

            $this->assertPermission(
                $finalize ? 'magang_assessment.finalize' : ($penilaian ? 'magang_assessment.edit' : 'magang_assessment.create'),
                $finalize ? 'memfinalisasi penilaian akhir' : 'menyimpan penilaian akhir',
            );

            $peserta = $this->repository->findDetailed($pesertaId);

            if ($penilaian === null) {
                $issues = $this->readinessIssues($peserta);

                if ($issues !== []) {
                    throw ValidationException::withMessages(['penilaian' => ['Peserta belum siap dinilai.', ...$issues]]);
                }
            }

            $attributes = $this->resolveAttributes($data);
            $before = $penilaian ? $this->snapshot($penilaian) : null;

            if ($penilaian === null) {
                $penilaian = MagangPenilaianAkhir::query()->create($attributes + [
                    'peserta_id' => $pesertaId,
                    'status' => MagangPenilaianAkhirStatus::InProgress->value,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                $this->history->record($penilaian, MagangPenilaianAkhirEvent::Created, 'Peserta: '.$peserta->full_name, 'Metode: '.$penilaian->method->label().'.');
            } else {
                $penilaian->update($attributes + ['updated_by' => Auth::id()]);
            }

            $changes = $before ? $this->diff($before, $this->snapshot($penilaian)) : null;

            if (! $finalize) {
                if ($before !== null) {
                    $this->history->record($penilaian, MagangPenilaianAkhirEvent::DraftSaved, 'Peserta: '.$peserta->full_name, $changes ? null : 'Tidak ada perubahan isian.', $changes);
                }

                return $penilaian;
            }

            $issues = $this->finalizationIssues($peserta, $penilaian);

            if ($issues !== []) {
                throw ValidationException::withMessages(['finalize' => $issues]);
            }

            $penilaian->update([
                'status' => MagangPenilaianAkhirStatus::Completed->value,
                'finalized_at' => Carbon::now(),
                'finalized_by' => Auth::id(),
                'summary_snapshot' => $this->summarySnapshot($this->recap($peserta)),
            ]);

            $this->history->record(
                $penilaian,
                MagangPenilaianAkhirEvent::Finalized,
                'Peserta: '.$peserta->full_name,
                $penilaian->predikat_code || $penilaian->final_score !== null
                    ? 'Hasil: '.$penilaian->resultLabel().'. Metode: '.$penilaian->method->label().'.'
                    : 'Difinalisasi dengan metode '.$penilaian->method->label().' (tanpa nilai/predikat).',
                $changes,
            );

            $this->afterCommit(fn () => event(new MagangPenilaianAkhirFinalized($penilaian->fresh())));

            return $penilaian;
        }, $finalize ? 'Magang final assessment finalized' : 'Magang final assessment draft saved', ['peserta_id' => $pesertaId]);
    }

    /**
     * Susun atribut sesuai metode. Predikat otomatis hanya dari rentang Master Predikat; tanpa rentang, predikat
     * dipilih petugas. Field yang tidak dipakai metode dikosongkan agar tidak ada nilai "tersembunyi".
     *
     * @return array<string, mixed>
     */
    protected function resolveAttributes(MagangPenilaianAkhirData $data): array
    {
        $method = $data->method;
        $score = $method->usesScore() && $data->finalScore !== null ? round((float) $data->finalScore, 2) : null;
        $predikat = null;

        if ($method->usesPredicate()) {
            $chosen = $data->predikatId
                ? AssessmentPredicate::query()->active()->find($data->predikatId)
                : null;

            if ($data->predikatId && $chosen === null) {
                throw ValidationException::withMessages(['predikat_id' => 'Predikat tidak ditemukan atau sudah nonaktif.']);
            }

            $auto = $score !== null && in_array($method, [MagangAssessmentMethod::Numeric, MagangAssessmentMethod::Manual], true)
                ? $this->predicates->resolveForScore($score)
                : null;

            $predikat = match ($method) {
                MagangAssessmentMethod::Numeric => $this->predicates->hasConfiguredRanges() ? $auto : $chosen,
                MagangAssessmentMethod::Manual => $chosen ?? $auto,
                default => $chosen,
            };
        }

        return [
            'method' => $method->value,
            'final_score' => $score,
            'predikat_id' => $predikat?->id,
            'predikat_code' => $predikat?->code,
            'predikat_name' => $predikat?->name,
            'final_notes' => $data->finalNotes,
            'follow_up_summary' => $data->followUpSummary,
        ];
    }

    protected function assertPermission(string $permission, string $action, string $key = 'penilaian'): void
    {
        $user = Auth::user();

        if ($user === null || ! $user->hasEffectivePermission($permission)) {
            throw ValidationException::withMessages([$key => 'Anda tidak memiliki izin '.$action.'.']);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function snapshot(MagangPenilaianAkhir $penilaian): array
    {
        return [
            'Metode' => $penilaian->method?->label() ?? '—',
            'Nilai akhir' => $penilaian->scoreLabel(),
            'Predikat' => $penilaian->predikat_code ?? '—',
            'Catatan akhir' => $penilaian->final_notes ?? '—',
            'Ringkasan tindak lanjut' => $penilaian->follow_up_summary ?? '—',
        ];
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @return array<string, array{from: string, to: string}>
     */
    protected function diff(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $label => $value) {
            if (($before[$label] ?? '—') !== $value) {
                $changes[$label] = ['from' => $before[$label] ?? '—', 'to' => $value];
            }
        }

        return $changes;
    }

    /**
     * Ringkasan per periode yang dibekukan saat finalisasi (bukan salinan seluruh monitoring).
     *
     * @param  array{periods: list<array<string, mixed>>, aspects: list<array<string, mixed>>, totals: array<string, int>}  $recap
     * @return array<string, mixed>
     */
    protected function summarySnapshot(array $recap): array
    {
        return [
            'generated_at' => Carbon::now()->toIso8601String(),
            'totals' => $recap['totals'],
            'aspects' => collect($recap['aspects'])->map(fn (array $a) => ['code' => $a['code'], 'name' => $a['name'], 'type' => $a['type']->value])->all(),
            'periods' => collect($recap['periods'])->where('cancelled', false)->map(fn (array $p) => [
                'penempatan_id' => $p['penempatan']->id,
                'lembar_id' => $p['lembar']?->id,
                'period_number' => $p['penempatan']->period_number,
                'start_date' => $p['penempatan']->start_date->toDateString(),
                'end_date' => $p['penempatan']->end_date->toDateString(),
                'ruangan' => $p['penempatan']->ruangan?->name,
                'ci' => $p['penempatan']->ci?->name,
                'entries_count' => $p['entries_count'],
                'sheet_status' => $p['sheet_status']->value,
                'sheet_completed_at' => $p['lembar']?->completed_at?->toIso8601String(),
                'follow_up_count' => count($p['follow_ups']),
                'aspects' => collect($p['cells'])->map(fn (array $cell) => $cell['label'])->all(),
            ])->values()->all(),
        ];
    }

    /**
     * Sel rekap satu aspek pada satu periode, disajikan apa adanya dari seluruh monitoring periode tersebut.
     *
     * @param  Collection<int, MagangPemantauanEntry>  $entries
     * @return array{label: string, tone: string, detail: string}
     */
    protected function aspectCell(MonitoringAssessmentType $type, Collection $entries, string $code): array
    {
        $values = $entries
            ->map(fn (MagangPemantauanEntry $entry) => $entry->valuesByCode()->get($code)?->value)
            ->filter(fn ($value) => filled($value))
            ->values();
        $total = $entries->count();

        if ($values->isEmpty()) {
            return ['label' => '—', 'tone' => 'gray', 'detail' => $total > 0 ? 'Tidak diisi pada '.$total.' monitoring' : 'Belum ada monitoring'];
        }

        if ($type === MonitoringAssessmentType::YesNo) {
            $yes = $values->filter(fn ($v) => $v === 'yes')->count();
            $no = $values->filter(fn ($v) => $v === 'no')->count();
            $detail = 'Ya '.$yes.', Tidak '.$no.' dari '.$total.' monitoring';

            return match (true) {
                $no === 0 => ['label' => 'Ya', 'tone' => 'success', 'detail' => $detail],
                $yes === 0 => ['label' => 'Tidak', 'tone' => 'danger', 'detail' => $detail],
                default => ['label' => 'Ya '.$yes.' · Tidak '.$no, 'tone' => 'warning', 'detail' => $detail],
            };
        }

        if ($type === MonitoringAssessmentType::Numeric) {
            $numbers = $values->map(fn ($v) => (float) $v);
            $label = $numbers->count() <= 3
                ? $values->join(' / ')
                : AssessmentPredicate::formatScore($numbers->min()).'–'.AssessmentPredicate::formatScore($numbers->max());

            return ['label' => $label, 'tone' => 'info', 'detail' => $values->count().' nilai dari '.$total.' monitoring: '.$values->join(', ')];
        }

        if ($type === MonitoringAssessmentType::Choice) {
            $label = $values->countBy()->map(fn (int $count, string $option) => $option.' '.$count)->join(' · ');

            return ['label' => $label, 'tone' => 'info', 'detail' => $values->count().' dari '.$total.' monitoring'];
        }

        return ['label' => $values->count().' catatan', 'tone' => 'gray', 'detail' => $values->join(' | ')];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $periods
     * @return list<array{name: string, position: ?string, periods: list<string>, days: int, monitoring: int}>
     */
    protected function ciRecap(Collection $periods): array
    {
        return $periods
            ->groupBy(fn (array $p) => $p['penempatan']->ci_id ?? 'none')
            ->map(function (Collection $items) {
                $ci = $items->first()['penempatan']->ci;

                return [
                    'name' => $ci?->name ?? '—',
                    'position' => $ci?->position,
                    'periods' => $items->map(fn (array $p) => $p['penempatan']->periodLabel().' · '.($p['penempatan']->ruangan?->name ?? '—'))->values()->all(),
                    'days' => (int) $items->sum(fn (array $p) => $p['penempatan']->durationDays()),
                    'monitoring' => (int) $items->sum('entries_count'),
                ];
            })
            ->values()
            ->all();
    }
}
