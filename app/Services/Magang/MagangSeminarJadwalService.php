<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangSeminarJadwalRepositoryInterface;
use App\DTOs\Magang\MagangKehadiranData;
use App\DTOs\Magang\MagangSeminarJadwalData;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarJadwalPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangSeminarEvent;
use App\Support\Enums\MagangSeminarJadwalStatus;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Jadwal seminar magang: satu jadwal untuk banyak peserta yang pengajuannya disetujui.
 *
 * Keikutsertaan tidak dihapus; peserta yang dikeluarkan/dijadwalkan ulang ditandai removed_at dan jadwal ulang
 * selalu membuat baris baru. Status pengajuan (Terjadwal/Selesai/Tidak Hadir) dihitung ulang dari keikutsertaan.
 */
class MagangSeminarJadwalService extends BaseService
{
    use RunsAfterCommit;

    protected const SCHEDULE_FIELDS = ['date', 'start_time', 'end_time', 'location', 'notes'];

    public function __construct(
        protected MagangSeminarJadwalRepositoryInterface $repository,
        protected MagangSeminarNumberGenerator $numberGenerator,
        protected MagangSeminarHistoryRecorder $history,
        protected MagangMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginate($params);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->repository->statusCounts($filters);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function readyPeserta(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateReady($params);
    }

    public function activeOptions(?string $exceptId = null): Collection
    {
        return $this->repository->activeOptions($exceptId);
    }

    public function find(string $id): MagangSeminarJadwal
    {
        return $this->repository->findDetailed($id);
    }

    /**
     * Kandidat peserta beserta alasan bila belum dapat ditambahkan ke jadwal.
     *
     * @return Collection<int, array{peserta: MagangPeserta, reason: ?string}>
     */
    public function candidates(MagangSeminarJadwal $jadwal, ?string $search = null, bool $all = false): Collection
    {
        $list = $this->repository->candidates($search, $all);

        return $list->map(fn (MagangPeserta $peserta) => [
            'peserta' => $peserta,
            'reason' => $this->eligibilityReason($peserta, $jadwal),
        ])->sortBy(fn (array $item) => $item['reason'] === null ? 0 : 1)->values();
    }

    /**
     * Alasan peserta belum dapat dijadwalkan; null bila memenuhi syarat.
     * Membutuhkan relasi penilaianAkhir dan seminarAktif.keikutsertaan.jadwal.
     */
    public function eligibilityReason(MagangPeserta $peserta, ?MagangSeminarJadwal $target = null, ?string $ignoreRowId = null): ?string
    {
        $peserta->loadMissing(['penilaianAkhir', 'seminarAktif.keikutsertaan.jadwal']);
        $pengajuan = $peserta->seminarAktif;

        if (! $peserta->hasCompletedFinalAssessment()) {
            return 'Penilaian akhir peserta belum selesai.';
        }

        if (! $pengajuan || ! $pengajuan->isParticipating()) {
            return 'Peserta tidak mengajukan seminar.';
        }

        $blocked = match ($pengajuan->status) {
            MagangSeminarStatus::Submitted, MagangSeminarStatus::RevisionRequired => 'Pengajuan seminar belum disetujui.',
            MagangSeminarStatus::Rejected => 'Pengajuan seminar ditolak.',
            MagangSeminarStatus::Completed => 'Peserta sudah menyelesaikan seminar.',
            default => null,
        };

        if ($blocked) {
            return $blocked;
        }

        $active = $pengajuan->keikutsertaan->filter(fn (MagangSeminarJadwalPeserta $row) => $row->isActive()
            && $row->id !== $ignoreRowId
            && $row->jadwal?->isActive() === true);

        if ($target && $active->contains(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal_id === $target->id)) {
            return 'Peserta sudah terdaftar pada jadwal ini.';
        }

        if ($target && ($clash = $active->first(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->overlaps($target)))) {
            return 'Peserta sudah memiliki jadwal seminar aktif yang bentrok ('.$clash->jadwal->code.', '
                .$clash->jadwal->formattedDate(false).' '.$clash->jadwal->timeRange().').';
        }

        if ($current = $active->first()) {
            return 'Peserta sudah terdaftar pada jadwal seminar aktif '.$current->jadwal->code
                .' ('.$current->jadwal->formattedDate(false).'). Gunakan Jadwalkan Ulang untuk memindahkan peserta.';
        }

        return null;
    }

    public function create(MagangSeminarJadwalData $data, bool $publish = false): MagangSeminarJadwal
    {
        return $this->transaction(function () use ($data, $publish) {
            $jadwal = MagangSeminarJadwal::query()->create(array_merge($data->toArray(), [
                'code' => $this->numberGenerator->generate(),
                'status' => ($publish ? MagangSeminarJadwalStatus::Scheduled : MagangSeminarJadwalStatus::Draft)->value,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
                'scheduled_at' => $publish ? now() : null,
                'scheduled_by' => $publish ? Auth::id() : null,
            ]));

            $this->history->record(MagangSeminarEvent::ScheduleCreated, jadwalId: $jadwal->id, subject: $jadwal->code, notes: $this->describe($jadwal));

            if ($publish) {
                $this->history->record(MagangSeminarEvent::SchedulePublished, jadwalId: $jadwal->id, subject: $jadwal->code);
            }

            return $jadwal;
        }, 'Jadwal seminar magang dibuat', ['publish' => $publish]);
    }

    public function update(string $id, MagangSeminarJadwalData $data): MagangSeminarJadwal
    {
        return $this->transaction(function () use ($id, $data) {
            $jadwal = $this->repository->lockForUpdate($id);

            if (! $jadwal->isEditable()) {
                throw ValidationException::withMessages(['date' => 'Jadwal berstatus "'.$jadwal->status->label().'" tidak dapat diubah.']);
            }

            $previous = $this->describe($jadwal);
            $changes = $this->diff($jadwal, $data);

            if ($changes === []) {
                return $jadwal;
            }

            $updated = clone $jadwal;
            $updated->fill($data->toArray());
            $rows = $jadwal->keikutsertaanAktif()->with(['peserta', 'pengajuan.keikutsertaan.jadwal'])->get();

            if (isset($changes['date']) || isset($changes['start_time']) || isset($changes['end_time'])) {
                $errors = [];

                foreach ($rows as $row) {
                    $clash = $row->pengajuan?->keikutsertaan->first(fn (MagangSeminarJadwalPeserta $other) => $other->id !== $row->id
                        && $other->isActive()
                        && $other->jadwal?->isActive() === true
                        && $other->jadwal->overlaps($updated));

                    if ($clash && $row->peserta) {
                        $errors[] = $this->pesertaLabel($row->peserta).': bentrok dengan jadwal '.$clash->jadwal->code.'.';
                    }
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages(['date' => $errors]);
                }
            }

            $jadwal->update(array_merge($data->toArray(), ['updated_by' => Auth::id()]));

            $this->history->record(
                MagangSeminarEvent::ScheduleUpdated,
                jadwalId: $jadwal->id,
                subject: collect(array_keys($changes))->map(fn ($field) => $this->fieldLabel($field))->implode(', '),
                notes: $data->changeNote,
                changes: $changes,
            );

            if ($jadwal->status === MagangSeminarJadwalStatus::Scheduled) {
                $rowIds = $rows->pluck('id')->all();
                $note = $data->changeNote;
                $this->afterCommit(function () use ($rowIds, $previous, $note) {
                    foreach ($this->freshRows($rowIds) as $row) {
                        $this->mailNotifier->sendSeminarScheduleUpdated($row, $previous, $note);
                    }
                });
            }

            return $jadwal;
        }, 'Jadwal seminar magang diubah', ['jadwal_id' => $id]);
    }

    /**
     * Terbitkan jadwal draft (Draft → Terjadwal) dan kirim email jadwal ke seluruh peserta.
     */
    public function publish(string $id): MagangSeminarJadwal
    {
        return $this->transaction(function () use ($id) {
            $jadwal = $this->repository->lockForUpdate($id);

            if ($jadwal->status !== MagangSeminarJadwalStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Hanya jadwal berstatus Draft yang dapat diterbitkan.']);
            }

            $jadwal->update([
                'status' => MagangSeminarJadwalStatus::Scheduled->value,
                'scheduled_at' => now(),
                'scheduled_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $this->history->record(MagangSeminarEvent::SchedulePublished, jadwalId: $jadwal->id, subject: $jadwal->code);

            $rowIds = $jadwal->keikutsertaanAktif()->pluck('id')->all();
            $this->afterCommit(fn () => $this->notifyScheduled($rowIds));

            return $jadwal;
        }, 'Jadwal seminar magang diterbitkan', ['jadwal_id' => $id]);
    }

    /**
     * Tambah banyak peserta sekaligus. Semua berhasil atau semua dibatalkan.
     *
     * @param  list<string>  $pesertaIds
     */
    public function addParticipants(string $id, array $pesertaIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $pesertaIds))));

        if ($ids === []) {
            throw ValidationException::withMessages(['peserta_ids' => 'Pilih minimal satu peserta.']);
        }

        return $this->transaction(function () use ($id, $ids) {
            $jadwal = $this->repository->lockForUpdate($id);

            if (! $jadwal->isActive()) {
                throw ValidationException::withMessages(['peserta_ids' => 'Peserta hanya dapat ditambahkan pada jadwal berstatus Draft atau Terjadwal.']);
            }

            $pesertas = MagangPeserta::query()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            MagangSeminarPengajuan::query()->whereIn('peserta_id', $ids)->where('is_current', true)->lockForUpdate()->get();
            $pesertas->load(['penilaianAkhir', 'seminarAktif.keikutsertaan.jadwal']);

            $errors = [];

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);

                if (! $peserta) {
                    $errors[] = 'Peserta tidak ditemukan.';

                    continue;
                }

                if ($reason = $this->eligibilityReason($peserta, $jadwal)) {
                    $errors[] = $this->pesertaLabel($peserta).': '.$reason;
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages(['peserta_ids' => $errors]);
            }

            $rowIds = [];

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);
                $row = MagangSeminarJadwalPeserta::query()->create([
                    'jadwal_id' => $jadwal->id,
                    'peserta_id' => $peserta->id,
                    'pengajuan_id' => $peserta->seminarAktif->id,
                    'attendance_status' => MagangKehadiranStatus::Pending->value,
                    'added_by' => Auth::id(),
                ]);
                $rowIds[] = $row->id;

                $this->history->record(MagangSeminarEvent::ParticipantAdded, $peserta->id, $peserta->seminarAktif->id, $jadwal->id, $jadwal->code.' · '.$this->pesertaLabel($peserta));
                $this->syncPengajuanStatus($peserta->seminarAktif->id);
            }

            if ($jadwal->status === MagangSeminarJadwalStatus::Scheduled) {
                $this->afterCommit(fn () => $this->notifyScheduled($rowIds));
            }

            return count($rowIds);
        }, 'Peserta ditambahkan ke jadwal seminar magang', ['jadwal_id' => $id, 'count' => count($ids)]);
    }

    public function removeParticipant(string $rowId, ?string $reason = null): MagangSeminarJadwalPeserta
    {
        return $this->transaction(function () use ($rowId, $reason) {
            $row = MagangSeminarJadwalPeserta::query()->lockForUpdate()->findOrFail($rowId);
            $jadwal = $this->repository->lockForUpdate($row->jadwal_id);

            if (! $jadwal->isActive()) {
                throw ValidationException::withMessages(['participant' => 'Peserta hanya dapat dikeluarkan dari jadwal berstatus Draft atau Terjadwal.']);
            }

            if (! $row->isActive()) {
                throw ValidationException::withMessages(['participant' => 'Peserta sudah tidak terdaftar pada jadwal ini.']);
            }

            $row->update([
                'removed_at' => now(),
                'removal_type' => MagangSeminarJadwalPeserta::REMOVAL_REMOVED,
                'removal_reason' => filled($reason) ? $reason : null,
                'removed_by' => Auth::id(),
            ]);

            $peserta = $row->peserta()->firstOrFail();
            $this->history->record(MagangSeminarEvent::ParticipantRemoved, $peserta->id, $row->pengajuan_id, $jadwal->id, $jadwal->code.' · '.$this->pesertaLabel($peserta), $reason);
            $this->syncPengajuanStatus($row->pengajuan_id);

            return $row;
        }, 'Peserta dikeluarkan dari jadwal seminar magang', ['row_id' => $rowId]);
    }

    public function recordAttendance(string $rowId, MagangKehadiranData $data): MagangSeminarJadwalPeserta
    {
        if (! in_array($data->status, MagangKehadiranStatus::decisions(), true)) {
            throw ValidationException::withMessages(['status' => 'Pilih status kehadiran Hadir atau Tidak Hadir.']);
        }

        return $this->transaction(function () use ($rowId, $data) {
            $row = MagangSeminarJadwalPeserta::query()->lockForUpdate()->findOrFail($rowId);
            $jadwal = $this->repository->lockForUpdate($row->jadwal_id);

            $this->assertAttendanceAllowed($jadwal);

            if (! $row->isActive()) {
                throw ValidationException::withMessages(['status' => 'Peserta sudah tidak terdaftar pada jadwal ini.']);
            }

            $previous = $row->attendance();

            $row->update([
                'attendance_status' => $data->status->value,
                'attended_at' => $data->attendedAt,
                'notes' => $data->notes,
                'attendance_recorded_by' => Auth::id(),
                'attendance_recorded_at' => now(),
            ]);

            $peserta = $row->peserta()->firstOrFail();
            $this->history->record(
                MagangSeminarEvent::AttendanceRecorded,
                $peserta->id,
                $row->pengajuan_id,
                $jadwal->id,
                $jadwal->code.' · '.$this->pesertaLabel($peserta).' · '.$data->status->label(),
                collect([$data->attendedAt ? 'Jam hadir: '.$data->attendedAt : null, $data->notes])->filter()->implode("\n"),
                $previous !== $data->status ? ['attendance_status' => ['from' => $previous->value, 'to' => $data->status->value]] : null,
            );

            return $row;
        }, 'Kehadiran seminar magang dicatat', ['row_id' => $rowId, 'status' => $data->status->value]);
    }

    /**
     * Tandai seluruh peserta yang belum diisi sebagai Hadir.
     */
    public function markRemainingPresent(string $id): int
    {
        return $this->transaction(function () use ($id) {
            $jadwal = $this->repository->lockForUpdate($id);
            $this->assertAttendanceAllowed($jadwal);

            $rows = $jadwal->keikutsertaanAktif()
                ->where('attendance_status', MagangKehadiranStatus::Pending->value)
                ->with('peserta')
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                $row->update([
                    'attendance_status' => MagangKehadiranStatus::Present->value,
                    'attendance_recorded_by' => Auth::id(),
                    'attendance_recorded_at' => now(),
                ]);

                $this->history->record(
                    MagangSeminarEvent::AttendanceRecorded,
                    $row->peserta_id,
                    $row->pengajuan_id,
                    $jadwal->id,
                    $jadwal->code.' · '.($row->peserta ? $this->pesertaLabel($row->peserta).' · ' : '').MagangKehadiranStatus::Present->label(),
                );
            }

            return $rows->count();
        }, 'Kehadiran seminar magang ditandai hadir', ['jadwal_id' => $id]);
    }

    /**
     * Selesaikan seminar: seluruh kehadiran wajib terisi. Hadir → Selesai; Tidak Hadir → Tidak Hadir (dapat dijadwalkan ulang).
     */
    public function complete(string $id): MagangSeminarJadwal
    {
        return $this->transaction(function () use ($id) {
            $jadwal = $this->repository->lockForUpdate($id);

            if ($jadwal->status !== MagangSeminarJadwalStatus::Scheduled) {
                throw ValidationException::withMessages(['status' => 'Hanya jadwal berstatus Terjadwal yang dapat diselesaikan.']);
            }

            if ($jadwal->date->isFuture()) {
                throw ValidationException::withMessages(['status' => 'Seminar belum dapat diselesaikan sebelum tanggal pelaksanaan.']);
            }

            $rows = $jadwal->keikutsertaanAktif()->with('peserta')->get();

            if ($rows->isEmpty()) {
                throw ValidationException::withMessages(['status' => 'Belum ada peserta pada jadwal ini.']);
            }

            if ($rows->contains(fn (MagangSeminarJadwalPeserta $row) => $row->attendance() === MagangKehadiranStatus::Pending)) {
                throw ValidationException::withMessages(['status' => 'Masih terdapat peserta yang belum memiliki status kehadiran.']);
            }

            $jadwal->update([
                'status' => MagangSeminarJadwalStatus::Completed->value,
                'completed_at' => now(),
                'completed_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $present = $rows->filter(fn (MagangSeminarJadwalPeserta $row) => $row->attendance() === MagangKehadiranStatus::Present);
            $this->history->record(
                MagangSeminarEvent::ScheduleCompleted,
                jadwalId: $jadwal->id,
                subject: $jadwal->code,
                notes: 'Hadir: '.$present->count().' · Tidak Hadir: '.($rows->count() - $present->count()),
            );

            foreach ($rows as $row) {
                $attended = $row->attendance() === MagangKehadiranStatus::Present;
                $this->history->record(
                    $attended ? MagangSeminarEvent::SeminarCompleted : MagangSeminarEvent::SeminarAbsent,
                    $row->peserta_id,
                    $row->pengajuan_id,
                    $jadwal->id,
                    $jadwal->code.($row->peserta ? ' · '.$this->pesertaLabel($row->peserta) : ''),
                );
                $this->syncPengajuanStatus($row->pengajuan_id);
            }

            $presentIds = $present->pluck('id')->all();
            $this->afterCommit(function () use ($presentIds) {
                foreach ($this->freshRows($presentIds) as $row) {
                    $this->mailNotifier->sendSeminarCompleted($row);
                }
            });

            return $jadwal;
        }, 'Seminar magang diselesaikan', ['jadwal_id' => $id]);
    }

    /**
     * Batalkan jadwal (alasan wajib). Peserta kembali dapat dijadwalkan; jadwal tetap tersimpan sebagai riwayat.
     */
    public function cancel(string $id, string $reason): MagangSeminarJadwal
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return $this->transaction(function () use ($id, $reason) {
            $jadwal = $this->repository->lockForUpdate($id);

            if (! $jadwal->isActive()) {
                throw ValidationException::withMessages(['reason' => 'Jadwal berstatus "'.$jadwal->status->label().'" tidak dapat dibatalkan.']);
            }

            $wasScheduled = $jadwal->status === MagangSeminarJadwalStatus::Scheduled;

            $jadwal->update([
                'status' => MagangSeminarJadwalStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancellation_reason' => $reason,
                'updated_by' => Auth::id(),
            ]);

            $this->history->record(MagangSeminarEvent::ScheduleCancelled, jadwalId: $jadwal->id, subject: $jadwal->code, notes: $reason);

            $rows = $jadwal->keikutsertaanAktif()->get();

            foreach ($rows as $row) {
                $this->history->record(MagangSeminarEvent::ScheduleCancelled, $row->peserta_id, $row->pengajuan_id, $jadwal->id, $jadwal->code, $reason);
                $this->syncPengajuanStatus($row->pengajuan_id);
            }

            if ($wasScheduled) {
                $rowIds = $rows->pluck('id')->all();
                $this->afterCommit(function () use ($rowIds, $reason) {
                    foreach ($this->freshRows($rowIds) as $row) {
                        $this->mailNotifier->sendSeminarCancelled($row, $reason);
                    }
                });
            }

            return $jadwal;
        }, 'Jadwal seminar magang dibatalkan', ['jadwal_id' => $id]);
    }

    /**
     * Jadwalkan ulang ke jadwal lain dengan baris keikutsertaan baru. Dari jadwal aktif: baris lama ditandai dijadwalkan ulang.
     * Dari jadwal selesai (Tidak Hadir) atau dibatalkan: baris lama tetap sebagai riwayat.
     */
    public function reschedule(string $rowId, string $targetId, ?string $reason = null): MagangSeminarJadwalPeserta
    {
        return $this->transaction(function () use ($rowId, $targetId, $reason) {
            $row = MagangSeminarJadwalPeserta::query()->lockForUpdate()->findOrFail($rowId);
            $source = $this->repository->lockForUpdate($row->jadwal_id);

            if (! $row->isActive()) {
                throw ValidationException::withMessages(['target_jadwal_id' => 'Keikutsertaan ini sudah dipindahkan/dikeluarkan.']);
            }

            if ($source->status === MagangSeminarJadwalStatus::Completed && $row->attendance() !== MagangKehadiranStatus::Absent) {
                throw ValidationException::withMessages(['target_jadwal_id' => 'Hanya peserta Tidak Hadir yang dapat dijadwalkan ulang dari seminar yang sudah selesai.']);
            }

            if ($targetId === $source->id) {
                throw ValidationException::withMessages(['target_jadwal_id' => 'Pilih jadwal seminar yang berbeda.']);
            }

            $target = $this->repository->lockForUpdate($targetId);

            if (! $target->isActive()) {
                throw ValidationException::withMessages(['target_jadwal_id' => 'Jadwal tujuan harus berstatus Draft atau Terjadwal.']);
            }

            $peserta = MagangPeserta::query()->lockForUpdate()->findOrFail($row->peserta_id);
            $peserta->load(['penilaianAkhir', 'seminarAktif.keikutsertaan.jadwal']);

            if ($peserta->seminarAktif?->id !== $row->pengajuan_id) {
                throw ValidationException::withMessages(['target_jadwal_id' => 'Keikutsertaan ini milik pengajuan seminar yang sudah tidak berlaku.']);
            }

            if ($message = $this->eligibilityReason($peserta, $target, $row->id)) {
                throw ValidationException::withMessages(['target_jadwal_id' => $message]);
            }

            if ($source->isActive()) {
                $row->update([
                    'removed_at' => now(),
                    'removal_type' => MagangSeminarJadwalPeserta::REMOVAL_RESCHEDULED,
                    'removal_reason' => trim('Dijadwalkan ulang ke '.$target->code.'. '.($reason ?? '')),
                    'removed_by' => Auth::id(),
                ]);
            }

            $newRow = MagangSeminarJadwalPeserta::query()->create([
                'jadwal_id' => $target->id,
                'peserta_id' => $peserta->id,
                'pengajuan_id' => $row->pengajuan_id,
                'attendance_status' => MagangKehadiranStatus::Pending->value,
                'added_by' => Auth::id(),
                'rescheduled_from_id' => $row->id,
            ]);

            $label = $this->pesertaLabel($peserta);
            $this->history->record(MagangSeminarEvent::ParticipantRescheduled, $peserta->id, $row->pengajuan_id, $source->id, $label.' → '.$target->code, $reason);
            $this->history->record(MagangSeminarEvent::ParticipantRescheduled, $peserta->id, $row->pengajuan_id, $target->id, $label.' ← '.$source->code, $reason);
            $this->syncPengajuanStatus($row->pengajuan_id);

            if ($target->status === MagangSeminarJadwalStatus::Scheduled) {
                $newRowId = $newRow->id;
                $previous = $source->code.' · '.$this->describe($source);
                $this->afterCommit(function () use ($newRowId, $previous) {
                    foreach ($this->freshRows([$newRowId]) as $fresh) {
                        $this->mailNotifier->sendSeminarScheduled($fresh, $previous);
                    }
                });
            }

            return $newRow;
        }, 'Peserta seminar magang dijadwalkan ulang', ['row_id' => $rowId, 'target_id' => $targetId]);
    }

    /**
     * Hitung ulang status pengajuan dari keikutsertaan: Selesai (hadir pada seminar selesai) → Terjadwal (jadwal aktif)
     * → Tidak Hadir → Disetujui. Pengajuan di luar tahap penjadwalan tidak diubah.
     */
    public function syncPengajuanStatus(string $pengajuanId): void
    {
        $pengajuan = MagangSeminarPengajuan::query()->find($pengajuanId);
        $schedulingStates = [MagangSeminarStatus::Approved, MagangSeminarStatus::Scheduled, MagangSeminarStatus::Completed, MagangSeminarStatus::Absent];

        if (! $pengajuan || ! $pengajuan->isParticipating() || ! in_array($pengajuan->status, $schedulingStates, true)) {
            return;
        }

        $rows = MagangSeminarJadwalPeserta::query()
            ->with('jadwal')
            ->where('pengajuan_id', $pengajuanId)
            ->whereNull('removed_at')
            ->get()
            ->filter(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal !== null);

        $completed = $rows
            ->filter(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->status === MagangSeminarJadwalStatus::Completed
                && $row->attendance() === MagangKehadiranStatus::Present)
            ->sortBy(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->completed_at)
            ->first();

        $status = match (true) {
            $completed !== null => MagangSeminarStatus::Completed,
            $rows->contains(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->isActive()) => MagangSeminarStatus::Scheduled,
            $rows->contains(fn (MagangSeminarJadwalPeserta $row) => $row->jadwal->status === MagangSeminarJadwalStatus::Completed
                && $row->attendance() === MagangKehadiranStatus::Absent) => MagangSeminarStatus::Absent,
            default => MagangSeminarStatus::Approved,
        };

        $pengajuan->update([
            'status' => $status->value,
            'completed_at' => $completed?->jadwal->completed_at,
        ]);
    }

    protected function assertAttendanceAllowed(MagangSeminarJadwal $jadwal): void
    {
        $message = match (true) {
            $jadwal->status === MagangSeminarJadwalStatus::Draft => 'Terbitkan jadwal terlebih dahulu sebelum mencatat kehadiran.',
            $jadwal->status === MagangSeminarJadwalStatus::Completed => 'Seminar sudah diselesaikan; kehadiran tidak dapat diubah.',
            $jadwal->status === MagangSeminarJadwalStatus::Cancelled => 'Jadwal seminar sudah dibatalkan.',
            $jadwal->date->isFuture() => 'Kehadiran dapat dicatat mulai tanggal pelaksanaan seminar.',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    /**
     * @return array<string, array{from: ?string, to: ?string}>
     */
    protected function diff(MagangSeminarJadwal $jadwal, MagangSeminarJadwalData $data): array
    {
        $current = [
            'date' => $jadwal->date?->format('Y-m-d'),
            'start_time' => $jadwal->startTime(),
            'end_time' => $jadwal->endTime(),
            'location' => $jadwal->location,
            'notes' => $jadwal->notes,
        ];
        $next = $data->toArray();
        $changes = [];

        foreach (self::SCHEDULE_FIELDS as $field) {
            $from = filled($current[$field]) ? (string) $current[$field] : null;
            $to = filled($next[$field]) ? (string) $next[$field] : null;

            if ($from !== $to) {
                $changes[$field] = ['from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    protected function fieldLabel(string $field): string
    {
        return match ($field) {
            'date' => 'Tanggal',
            'start_time' => 'Waktu mulai',
            'end_time' => 'Waktu selesai',
            'location' => 'Lokasi',
            'notes' => 'Catatan',
            default => $field,
        };
    }

    protected function describe(MagangSeminarJadwal $jadwal): string
    {
        return $jadwal->formattedDate().', '.$jadwal->timeRange().' · '.$jadwal->location;
    }

    protected function pesertaLabel(MagangPeserta $peserta): string
    {
        return $peserta->full_name.' ('.$peserta->registration_number.')';
    }

    /**
     * @param  list<string>  $rowIds
     * @return Collection<int, MagangSeminarJadwalPeserta>
     */
    protected function freshRows(array $rowIds): Collection
    {
        if ($rowIds === []) {
            return collect();
        }

        return MagangSeminarJadwalPeserta::query()
            ->with(['jadwal', 'pengajuan', 'peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram'])
            ->whereIn('id', $rowIds)
            ->get();
    }

    /**
     * @param  list<string>  $rowIds
     */
    protected function notifyScheduled(array $rowIds): void
    {
        foreach ($this->freshRows($rowIds) as $row) {
            $this->mailNotifier->sendSeminarScheduled($row);
        }
    }
}
