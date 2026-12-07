<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangPenempatanRepositoryInterface;
use App\DTOs\Magang\MagangPenempatanData;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\HospitalUnit;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Support\Enums\MagangPenempatanEvent;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Penempatan periode magang oleh DIKLAT: setiap periode milik satu peserta dengan satu ruangan dan satu CI.
 *
 * Aturan: periode berada dalam masa magang peserta, tidak tumpang tindih, dan tidak diubah setelah dimulai.
 * Perubahan pada periode berjalan dilakukan dengan membatalkan periode lama (beralasan) lalu membuat periode baru.
 * Nomor periode dihitung ulang dari urutan tanggal periode yang tidak dibatalkan; periode batal mempertahankan nomornya.
 */
class MagangPenempatanService extends BaseService
{
    use RunsAfterCommit;

    public function __construct(
        protected MagangPenempatanRepositoryInterface $repository,
        protected MagangPenempatanHistoryRecorder $history,
        protected MagangMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginatePeserta($params);
    }

    /**
     * @return array{ready: int, placed: int, active: int, upcoming: int, no_next: int}
     */
    public function summary(): array
    {
        return $this->repository->summary();
    }

    public function findPeserta(string $id): MagangPeserta
    {
        return $this->repository->findPeserta($id);
    }

    /**
     * @param  list<string>  $ids
     */
    public function pesertaForBulk(array $ids): Collection
    {
        return $this->repository->pesertaForBulk($ids);
    }

    public function roomOptions(?string $includeId = null): Collection
    {
        return $this->repository->roomOptions($includeId);
    }

    public function instructorOptions(?string $includeId = null): Collection
    {
        return $this->repository->instructorOptions($includeId);
    }

    public function campusOptions(): Collection
    {
        return $this->repository->campusOptions();
    }

    public function maxPeriodNumber(): int
    {
        return $this->repository->maxPeriodNumber();
    }

    /**
     * Alasan peserta belum dapat ditempatkan; null bila memenuhi syarat.
     */
    public function eligibilityReason(MagangPeserta $peserta): ?string
    {
        $peserta->loadMissing('tagihanAktif');

        if ($peserta->status !== MagangPesertaStatus::Verified) {
            return 'Peserta belum dapat ditempatkan karena pendaftaran belum lolos verifikasi.';
        }

        if ($peserta->tagihanAktif?->status !== MagangTagihanStatus::Paid) {
            return 'Peserta belum dapat ditempatkan karena pembayaran belum lunas.';
        }

        $orientation = $peserta->orientationStatus();

        if ($orientation === MagangPesertaOrientasiStatus::Absent) {
            return 'Peserta belum dapat ditempatkan karena tidak hadir pada orientasi. Jadwalkan ulang orientasi terlebih dahulu.';
        }

        if ($orientation !== MagangPesertaOrientasiStatus::Completed) {
            return 'Peserta belum dapat ditempatkan karena belum menyelesaikan orientasi.';
        }

        if (! $peserta->hasInternshipPeriod()) {
            return 'Masa magang peserta belum ditentukan. Atur tanggal mulai dan selesai magang terlebih dahulu.';
        }

        return null;
    }

    /**
     * Validasi rentang periode terhadap masa magang dan periode lain milik peserta.
     * Error menolak penyimpanan; warning (mis. jeda antar periode) hanya informasi.
     *
     * @return array{errors: list<string>, warnings: list<string>}
     */
    public function checkPeriod(MagangPeserta $peserta, string $start, string $end, ?string $ignoreId = null): array
    {
        $errors = [];
        $warnings = [];

        $startDate = $this->parseDate($start);
        $endDate = $this->parseDate($end);

        if (! $startDate || ! $endDate) {
            return ['errors' => ['Tanggal mulai dan tanggal selesai wajib diisi.'], 'warnings' => []];
        }

        if ($endDate->lt($startDate)) {
            return ['errors' => ['Tanggal selesai tidak boleh sebelum tanggal mulai.'], 'warnings' => []];
        }

        if ($peserta->hasInternshipPeriod()
            && ($startDate->lt($peserta->internship_start_date) || $endDate->gt($peserta->internship_end_date))) {
            $errors[] = 'Periode penempatan harus berada dalam masa magang peserta ('.$peserta->internshipPeriodLabel().').';
        }

        $others = $peserta->penempatan
            ->reject(fn (MagangPenempatan $item) => $item->isCancelled() || $item->id === $ignoreId)
            ->sortBy(fn (MagangPenempatan $item) => $item->start_date->toDateString())
            ->values();

        $conflicts = $others->filter(fn (MagangPenempatan $item) => $item->overlaps($startDate, $endDate));

        foreach ($conflicts as $conflict) {
            $message = 'Periode bertabrakan dengan '.$conflict->periodLabel().' ('.$conflict->dateRange().' · '
                .($conflict->ruangan?->name ?? '-').' / '.($conflict->ci?->name ?? '-').'). Satu peserta tidak boleh memiliki periode yang tumpang tindih.';

            if ($conflicts->count() === 1 && $conflict->start_date->lte($startDate)) {
                $message .= ' Periode berikutnya paling cepat dimulai '.$conflict->end_date->copy()->addDay()->translatedFormat('d F Y').'.';
            }

            $errors[] = $message;
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'warnings' => []];
        }

        $previous = $others->filter(fn (MagangPenempatan $item) => $item->end_date->lt($startDate))->last();
        $next = $others->first(fn (MagangPenempatan $item) => $item->start_date->gt($endDate));

        if ($previous && $previous->end_date->copy()->addDay()->lt($startDate)) {
            $warnings[] = 'Masih terdapat jeda periode '.MagangPenempatan::formatRange($previous->end_date->copy()->addDay(), $startDate->copy()->subDay())
                .' setelah '.$previous->periodLabel().'.';
        } elseif (! $previous && $peserta->internship_start_date && $peserta->internship_start_date->lt($startDate)) {
            $warnings[] = 'Masih terdapat jeda periode '.MagangPenempatan::formatRange($peserta->internship_start_date, $startDate->copy()->subDay())
                .' sejak awal masa magang.';
        }

        if ($next && $endDate->copy()->addDay()->lt($next->start_date)) {
            $warnings[] = 'Masih terdapat jeda periode '.MagangPenempatan::formatRange($endDate->copy()->addDay(), $next->start_date->copy()->subDay())
                .' sebelum '.$next->periodLabel().'.';
        }

        if ($startDate->lt(Carbon::today())) {
            $warnings[] = 'Tanggal mulai sudah lewat; periode langsung berstatus '
                .($endDate->lt(Carbon::today()) ? 'Selesai' : 'Aktif').' sesuai tanggal.';
        }

        return ['errors' => [], 'warnings' => $warnings];
    }

    /**
     * Usulan tanggal mulai periode berikutnya: sehari setelah periode terakhir, atau awal masa magang.
     */
    public function suggestedStart(MagangPeserta $peserta): ?string
    {
        $lastEnd = $peserta->penempatan
            ->reject(fn (MagangPenempatan $item) => $item->isCancelled())
            ->max(fn (MagangPenempatan $item) => $item->end_date->toDateString());

        $candidate = $lastEnd
            ? Carbon::parse($lastEnd)->addDay()
            : $peserta->internship_start_date?->copy();

        if (! $candidate || ($peserta->internship_end_date && $candidate->gt($peserta->internship_end_date))) {
            return null;
        }

        return $candidate->toDateString();
    }

    public function create(string $pesertaId, MagangPenempatanData $data): MagangPenempatan
    {
        return $this->transaction(function () use ($pesertaId, $data) {
            $peserta = $this->repository->lockPeserta($pesertaId);
            $peserta->load(['tagihanAktif', 'penempatan.ruangan', 'penempatan.ci']);

            if ($reason = $this->eligibilityReason($peserta)) {
                throw ValidationException::withMessages(['peserta' => $reason]);
            }

            [$room, $instructor] = $this->assertRoomAndInstructor($data->ruanganId, $data->ciId);
            $this->assertPeriod($peserta, $data);

            $penempatan = $this->store($peserta, $data);
            $this->renumber($peserta->id);
            $penempatan->refresh();

            $this->history->record(
                $peserta->id,
                MagangPenempatanEvent::Created,
                $penempatan->id,
                $penempatan->periodLabel().' · '.$penempatan->dateRange(),
                $data->notes,
                $this->snapshot($penempatan, $room, $instructor),
            );

            $penempatanId = $penempatan->id;
            $this->afterCommit(fn () => $this->notify([$penempatanId], 'assigned'));

            return $penempatan;
        }, 'Penempatan magang dibuat', ['peserta_id' => $pesertaId]);
    }

    /**
     * Pratinjau penetapan beberapa peserta tanpa menyimpan: daftar yang dapat diproses dan yang gagal beserta alasannya.
     *
     * @param  list<string>  $pesertaIds
     * @return array{ok: list<array{peserta: MagangPeserta, warnings: list<string>}>, failed: list<array{peserta: MagangPeserta, reason: string}>, errors: array<string, string>}
     */
    public function previewBulk(array $pesertaIds, MagangPenempatanData $data): array
    {
        $errors = $this->roomAndInstructorErrors($data->ruanganId, $data->ciId);
        $pesertas = $this->repository->pesertaForBulk($this->uniqueIds($pesertaIds));
        $pesertas->load(['penempatan.ruangan', 'penempatan.ci']);

        return $this->evaluateBulk($pesertas, $data) + ['errors' => $errors];
    }

    /**
     * Buat satu record penempatan untuk setiap peserta terpilih. Semua berhasil atau tidak ada yang disimpan.
     *
     * @param  list<string>  $pesertaIds
     * @return Collection<int, MagangPenempatan>
     */
    public function bulkAssign(array $pesertaIds, MagangPenempatanData $data): Collection
    {
        $ids = $this->uniqueIds($pesertaIds);

        if ($ids === []) {
            throw ValidationException::withMessages(['peserta_ids' => 'Pilih minimal satu peserta.']);
        }

        return $this->transaction(function () use ($ids, $data) {
            $pesertas = $this->repository->lockPesertaMany($ids);
            $pesertas->load(['tagihanAktif', 'penempatan.ruangan', 'penempatan.ci']);

            if ($pesertas->count() !== count($ids)) {
                throw ValidationException::withMessages(['peserta_ids' => 'Sebagian peserta tidak ditemukan.']);
            }

            [$room, $instructor] = $this->assertRoomAndInstructor($data->ruanganId, $data->ciId);
            $result = $this->evaluateBulk($pesertas->values(), $data);

            if ($result['failed'] !== []) {
                throw ValidationException::withMessages([
                    'peserta_ids' => array_map(
                        fn (array $item) => $item['peserta']->full_name.' ('.$item['peserta']->registration_number.'): '.$item['reason'],
                        $result['failed'],
                    ),
                ]);
            }

            $batchId = (string) Str::uuid();
            $created = collect();
            $note = 'Ditetapkan bersama '.count($ids).' peserta.';

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);
                $penempatan = $this->store($peserta, $data, $batchId);
                $this->renumber($peserta->id);
                $penempatan->refresh();

                $this->history->record(
                    $peserta->id,
                    MagangPenempatanEvent::BulkAssigned,
                    $penempatan->id,
                    $penempatan->periodLabel().' · '.$penempatan->dateRange(),
                    trim($note.' '.($data->notes ?? '')),
                    $this->snapshot($penempatan, $room, $instructor),
                    $batchId,
                );

                $created->push($penempatan);
            }

            $createdIds = $created->pluck('id')->all();
            $this->afterCommit(fn () => $this->notify($createdIds, 'assigned'));

            return $created;
        }, 'Penempatan magang beberapa peserta dibuat', ['count' => count($ids)]);
    }

    /**
     * Ubah periode yang belum dimulai. Perubahan dicatat sebagai data sebelum/sesudah.
     */
    public function update(string $id, MagangPenempatanData $data): MagangPenempatan
    {
        return $this->transaction(function () use ($id, $data) {
            $penempatan = $this->repository->lockPenempatan($id);
            $penempatan->load(['ruangan', 'ci']);

            if (! $penempatan->isEditable()) {
                throw ValidationException::withMessages([
                    'start_date' => 'Penempatan berstatus '.$penempatan->effectiveStatus()->label().' tidak dapat diubah. '
                        .($penempatan->effectiveStatus() === MagangPenempatanStatus::Active
                            ? 'Batalkan penempatan ini dengan alasan, lalu buat periode baru.'
                            : ''),
                ]);
            }

            $peserta = $this->repository->lockPeserta($penempatan->peserta_id);
            $peserta->load(['tagihanAktif', 'penempatan.ruangan', 'penempatan.ci']);

            [$room, $instructor] = $this->assertRoomAndInstructor($data->ruanganId, $data->ciId, $penempatan);
            $this->assertPeriod($peserta, $data, $penempatan->id);

            $before = $this->snapshot($penempatan, $penempatan->ruangan, $penempatan->ci);
            $previousLabel = $penempatan->summaryLabel();

            $penempatan->update([
                'start_date' => $data->startDate,
                'end_date' => $data->endDate,
                'ruangan_id' => $room->id,
                'ci_id' => $instructor->id,
                'notes' => $data->notes,
                'updated_by' => Auth::id(),
            ]);

            $this->renumber($peserta->id);
            $penempatan->refresh();

            $after = $this->snapshot($penempatan, $room, $instructor);
            $changes = [];

            foreach ($after as $field => $value) {
                if (($before[$field]['to'] ?? null) !== $value['to']) {
                    $changes[$field] = ['from' => $before[$field]['to'] ?? null, 'to' => $value['to']];
                }
            }

            if ($changes === []) {
                return $penempatan;
            }

            $this->history->record(
                $peserta->id,
                MagangPenempatanEvent::Updated,
                $penempatan->id,
                $penempatan->periodLabel().' · '.collect(array_keys($changes))->map(fn ($field) => $this->fieldLabel($field))->implode(', '),
                $data->changeNote,
                $changes,
            );

            $penempatanId = $penempatan->id;
            $note = $data->changeNote;
            $this->afterCommit(function () use ($penempatanId, $previousLabel, $note) {
                foreach ($this->freshPlacements([$penempatanId]) as $fresh) {
                    $this->mailNotifier->sendPlacementUpdated($fresh, $previousLabel, $note);
                }
            });

            return $penempatan;
        }, 'Penempatan magang diubah', ['penempatan_id' => $id]);
    }

    public function cancel(string $id, string $reason): MagangPenempatan
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return $this->transaction(function () use ($id, $reason) {
            $penempatan = $this->repository->lockPenempatan($id);

            if (! $penempatan->isCancellable()) {
                throw ValidationException::withMessages([
                    'reason' => 'Penempatan berstatus '.$penempatan->effectiveStatus()->label().' tidak dapat dibatalkan.',
                ]);
            }

            $statusBefore = $penempatan->effectiveStatus();

            $penempatan->update([
                'status' => MagangPenempatanStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancellation_reason' => $reason,
                'updated_by' => Auth::id(),
            ]);

            $this->renumber($penempatan->peserta_id);
            $penempatan->load(['ruangan', 'ci']);

            $this->history->record(
                $penempatan->peserta_id,
                MagangPenempatanEvent::Cancelled,
                $penempatan->id,
                $penempatan->periodLabel().' · '.$penempatan->dateRange().' · '.($penempatan->ruangan?->name ?? '-').' / '.($penempatan->ci?->name ?? '-'),
                $reason,
                ['status' => ['from' => $statusBefore->value, 'to' => MagangPenempatanStatus::Cancelled->value]],
            );

            $penempatanId = $penempatan->id;
            $this->afterCommit(function () use ($penempatanId, $reason) {
                foreach ($this->freshPlacements([$penempatanId]) as $fresh) {
                    $this->mailNotifier->sendPlacementCancelled($fresh, $reason);
                }
            });

            return $penempatan;
        }, 'Penempatan magang dibatalkan', ['penempatan_id' => $id]);
    }

    /**
     * Tetapkan masa magang untuk satu atau beberapa peserta (semua berhasil atau tidak ada yang disimpan).
     * Masa magang baru harus tetap mencakup seluruh periode penempatan yang sudah ada.
     *
     * @param  list<string>  $pesertaIds
     */
    public function setInternshipPeriod(array $pesertaIds, string $start, string $end, ?string $note = null): int
    {
        $ids = $this->uniqueIds($pesertaIds);
        $startDate = $this->parseDate($start);
        $endDate = $this->parseDate($end);

        if ($ids === []) {
            throw ValidationException::withMessages(['peserta_ids' => 'Pilih minimal satu peserta.']);
        }

        if (! $startDate || ! $endDate) {
            throw ValidationException::withMessages(['internship_start_date' => 'Tanggal mulai dan selesai magang wajib diisi.']);
        }

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages(['internship_end_date' => 'Tanggal selesai magang tidak boleh sebelum tanggal mulai.']);
        }

        return $this->transaction(function () use ($ids, $startDate, $endDate, $note) {
            $pesertas = $this->repository->lockPesertaMany($ids);
            $pesertas->load('penempatan');
            $errors = [];

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);

                if (! $peserta) {
                    $errors[] = 'Peserta tidak ditemukan.';

                    continue;
                }

                $label = $peserta->full_name.' ('.$peserta->registration_number.'): ';

                if ($peserta->status !== MagangPesertaStatus::Verified) {
                    $errors[] = $label.'masa magang hanya dapat diatur untuk peserta yang lolos verifikasi.';

                    continue;
                }

                $outside = $peserta->penempatan
                    ->reject(fn (MagangPenempatan $item) => $item->isCancelled())
                    ->filter(fn (MagangPenempatan $item) => $item->start_date->lt($startDate) || $item->end_date->gt($endDate));

                foreach ($outside as $item) {
                    $errors[] = $label.$item->periodLabel().' ('.$item->dateRange().') berada di luar masa magang baru.';
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages(['peserta_ids' => $errors]);
            }

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);
                $before = [
                    'internship_start_date' => $peserta->internship_start_date?->toDateString(),
                    'internship_end_date' => $peserta->internship_end_date?->toDateString(),
                ];

                $peserta->update([
                    'internship_start_date' => $startDate->toDateString(),
                    'internship_end_date' => $endDate->toDateString(),
                ]);

                $changes = collect($before)
                    ->map(fn ($from, $field) => ['from' => $from, 'to' => $peserta->{$field}->toDateString()])
                    ->filter(fn (array $change) => $change['from'] !== $change['to'])
                    ->all();

                if ($changes !== []) {
                    $this->history->record(
                        $peserta->id,
                        MagangPenempatanEvent::InternshipPeriodSet,
                        subject: MagangPenempatan::formatRange($startDate, $endDate),
                        notes: $note,
                        changes: $changes,
                    );
                }
            }

            return count($ids);
        }, 'Masa magang peserta ditetapkan', ['count' => count($ids)]);
    }

    /**
     * Nomor periode = urutan tanggal periode yang tidak dibatalkan. Periode batal mempertahankan nomornya sebagai histori.
     */
    public function renumber(string $pesertaId): void
    {
        $items = MagangPenempatan::query()
            ->where('peserta_id', $pesertaId)
            ->valid()
            ->orderBy('start_date')
            ->orderBy('created_at')
            ->get();

        foreach ($items->values() as $index => $item) {
            if ($item->period_number !== $index + 1) {
                $item->update(['period_number' => $index + 1]);
            }
        }
    }

    /**
     * @param  Collection<int, MagangPeserta>  $pesertas
     * @return array{ok: list<array{peserta: MagangPeserta, warnings: list<string>}>, failed: list<array{peserta: MagangPeserta, reason: string}>}
     */
    protected function evaluateBulk(Collection $pesertas, MagangPenempatanData $data): array
    {
        $ok = [];
        $failed = [];

        foreach ($pesertas as $peserta) {
            if ($reason = $this->eligibilityReason($peserta)) {
                $failed[] = ['peserta' => $peserta, 'reason' => $reason];

                continue;
            }

            $check = $this->checkPeriod($peserta, $data->startDate, $data->endDate);

            if ($check['errors'] !== []) {
                $failed[] = ['peserta' => $peserta, 'reason' => implode(' ', $check['errors'])];

                continue;
            }

            $ok[] = ['peserta' => $peserta, 'warnings' => $check['warnings']];
        }

        return ['ok' => $ok, 'failed' => $failed];
    }

    protected function store(MagangPeserta $peserta, MagangPenempatanData $data, ?string $batchId = null): MagangPenempatan
    {
        return MagangPenempatan::query()->create([
            'peserta_id' => $peserta->id,
            'period_number' => $peserta->penempatan->reject(fn (MagangPenempatan $item) => $item->isCancelled())->count() + 1,
            'start_date' => $data->startDate,
            'end_date' => $data->endDate,
            'ruangan_id' => $data->ruanganId,
            'ci_id' => $data->ciId,
            'status' => MagangPenempatanStatus::Scheduled->value,
            'notes' => $data->notes,
            'batch_id' => $batchId,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);
    }

    protected function assertPeriod(MagangPeserta $peserta, MagangPenempatanData $data, ?string $ignoreId = null): void
    {
        $check = $this->checkPeriod($peserta, $data->startDate, $data->endDate, $ignoreId);

        if ($check['errors'] !== []) {
            throw ValidationException::withMessages(['start_date' => $check['errors']]);
        }
    }

    /**
     * @return array{0: HospitalUnit, 1: ClinicalInstructor}
     */
    protected function assertRoomAndInstructor(string $ruanganId, string $ciId, ?MagangPenempatan $current = null): array
    {
        $errors = $this->roomAndInstructorErrors($ruanganId, $ciId, $current);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            HospitalUnit::query()->findOrFail($ruanganId),
            ClinicalInstructor::query()->findOrFail($ciId),
        ];
    }

    /**
     * Ruangan dan CI harus aktif. Ruangan/CI lama yang sudah dinonaktifkan tetap boleh dipertahankan saat mengubah periode.
     *
     * @return array<string, string>
     */
    protected function roomAndInstructorErrors(string $ruanganId, string $ciId, ?MagangPenempatan $current = null): array
    {
        $errors = [];
        $room = $ruanganId !== '' ? HospitalUnit::query()->find($ruanganId) : null;
        $instructor = $ciId !== '' ? ClinicalInstructor::query()->find($ciId) : null;

        if (! $room) {
            $errors['ruangan_id'] = 'Pilih ruangan dari Master Unit / Ruangan.';
        } elseif (! $room->is_active && $current?->ruangan_id !== $room->id) {
            $errors['ruangan_id'] = 'Ruangan '.$room->name.' tidak aktif dan tidak dapat dipilih untuk penempatan baru.';
        }

        if (! $instructor) {
            $errors['ci_id'] = 'Pilih Clinical Instructor (CI) dari Master CI.';
        } elseif (! $instructor->is_active && $current?->ci_id !== $instructor->id) {
            $errors['ci_id'] = 'CI '.$instructor->name.' tidak aktif dan tidak dapat dipilih untuk penempatan baru.';
        }

        return $errors;
    }

    /**
     * Data penempatan dalam bentuk mudah dibaca untuk audit (sebelum/sesudah).
     *
     * @return array<string, array{from: ?string, to: ?string}>
     */
    protected function snapshot(MagangPenempatan $penempatan, ?HospitalUnit $room, ?ClinicalInstructor $instructor): array
    {
        return [
            'start_date' => ['from' => null, 'to' => $penempatan->start_date?->toDateString()],
            'end_date' => ['from' => null, 'to' => $penempatan->end_date?->toDateString()],
            'ruangan' => ['from' => null, 'to' => $room?->name],
            'ci' => ['from' => null, 'to' => $instructor?->name],
            'notes' => ['from' => null, 'to' => filled($penempatan->notes) ? $penempatan->notes : null],
        ];
    }

    protected function fieldLabel(string $field): string
    {
        return match ($field) {
            'start_date' => 'Tanggal mulai',
            'end_date' => 'Tanggal selesai',
            'ruangan' => 'Ruangan',
            'ci' => 'CI',
            'notes' => 'Catatan',
            default => $field,
        };
    }

    protected function parseDate(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', (string) $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    protected function uniqueIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('strval', $ids))));
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, MagangPenempatan>
     */
    protected function freshPlacements(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return MagangPenempatan::query()
            ->with(['ruangan', 'ci', 'peserta.suratMasuk.campus', 'peserta.studyProgram'])
            ->whereIn('id', $ids)
            ->get();
    }

    /**
     * @param  list<string>  $ids
     */
    protected function notify(array $ids, string $type): void
    {
        foreach ($this->freshPlacements($ids) as $penempatan) {
            if ($type === 'assigned') {
                $this->mailNotifier->sendPlacementAssigned($penempatan);
            }
        }
    }
}
