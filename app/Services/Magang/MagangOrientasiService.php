<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangOrientasiRepositoryInterface;
use App\DTOs\Magang\MagangKehadiranData;
use App\DTOs\Magang\MagangOrientasiData;
use App\Models\Magang\MagangOrientasi;
use App\Models\Magang\MagangOrientasiPeserta;
use App\Models\Magang\MagangPeserta;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangOrientasiEvent;
use App\Support\Enums\MagangOrientasiStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Jadwal & pelaksanaan orientasi magang oleh DIKLAT.
 *
 * Alur: Lunas → Siap Orientasi → Terjadwal → Kehadiran dicatat → Orientasi Selesai → Siap Ditempatkan.
 * Data keikutsertaan tidak dihapus; peserta yang dikeluarkan/dipindahkan ditandai removed_at.
 * Status orientasi peserta (magang_peserta.orientation_status) dihitung ulang dari keikutsertaan.
 */
class MagangOrientasiService extends BaseService
{
    use RunsAfterCommit;

    protected const SCHEDULE_FIELDS = ['title', 'date', 'start_time', 'end_time', 'location', 'notes'];

    public function __construct(
        protected MagangOrientasiRepositoryInterface $repository,
        protected MagangOrientasiNumberGenerator $numberGenerator,
        protected MagangOrientasiHistoryRecorder $history,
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
     * @return array{today: int, upcoming: int, scheduled_participants: int, present: int, not_present: int, ready: int}
     */
    public function summary(): array
    {
        return $this->repository->summary();
    }

    /**
     * Jadwal per tanggal (Y-m-d) untuk satu bulan.
     *
     * @return Collection<string, Collection<int, MagangOrientasi>>
     */
    public function calendar(Carbon $month): Collection
    {
        return $this->repository
            ->calendar($month->copy()->startOfMonth(), $month->copy()->endOfMonth())
            ->groupBy(fn (MagangOrientasi $orientasi) => $orientasi->date->format('Y-m-d'));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function readyPeserta(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateReadyPeserta($params);
    }

    /**
     * Kandidat peserta beserta alasan bila belum dapat ditambahkan ke jadwal.
     *
     * @return Collection<int, array{peserta: MagangPeserta, reason: ?string}>
     */
    public function candidates(MagangOrientasi $orientasi, ?string $search = null, bool $all = false): Collection
    {
        $list = $this->repository->candidates($search, $all);
        $list->load('orientasiPeserta.orientasi');

        return $list->map(fn (MagangPeserta $peserta) => [
            'peserta' => $peserta,
            'reason' => $this->eligibilityReason($peserta, $orientasi),
        ])->sortBy(fn (array $item) => $item['reason'] === null ? 0 : 1)->values();
    }

    public function activeOptions(?string $exceptId = null): Collection
    {
        return $this->repository->activeOptions($exceptId);
    }

    public function find(string $id): MagangOrientasi
    {
        return $this->repository->findDetailed($id);
    }

    /**
     * Alasan peserta belum dapat dijadwalkan; null bila memenuhi syarat.
     */
    public function eligibilityReason(MagangPeserta $peserta, ?MagangOrientasi $target = null, ?string $ignoreRowId = null): ?string
    {
        $peserta->loadMissing(['tagihanAktif', 'orientasiPeserta.orientasi']);

        if ($peserta->status !== MagangPesertaStatus::Verified) {
            return 'Peserta belum dapat dijadwalkan karena pendaftaran belum lolos verifikasi.';
        }

        $tagihan = $peserta->tagihanAktif;

        if (! $tagihan) {
            return 'Peserta belum dapat dijadwalkan karena tarif belum ditetapkan.';
        }

        if ($tagihan->status !== MagangTagihanStatus::Paid) {
            return $tagihan->status === MagangTagihanStatus::AwaitingVerification
                ? 'Peserta belum dapat dijadwalkan karena pembayaran belum diverifikasi.'
                : 'Peserta belum dapat dijadwalkan karena pembayaran belum lunas.';
        }

        $rows = $peserta->orientasiPeserta->filter(fn (MagangOrientasiPeserta $row) => $row->isActive()
            && $row->orientasi
            && $row->id !== $ignoreRowId);

        if ($rows->contains(fn (MagangOrientasiPeserta $row) => $row->orientasi->status === MagangOrientasiStatus::Completed
            && $row->attendance() === MagangKehadiranStatus::Present)) {
            return 'Peserta sudah menyelesaikan orientasi.';
        }

        $active = $rows->filter(fn (MagangOrientasiPeserta $row) => $row->orientasi->isActive());

        if ($target && $active->contains(fn (MagangOrientasiPeserta $row) => $row->orientasi_id === $target->id)) {
            return 'Peserta sudah terdaftar pada jadwal ini.';
        }

        if ($target && $active->contains(fn (MagangOrientasiPeserta $row) => $row->orientasi->overlaps($target))) {
            return 'Peserta sudah memiliki jadwal orientasi pada tanggal/waktu tersebut.';
        }

        if ($current = $active->first()) {
            return 'Peserta sudah terdaftar pada jadwal orientasi aktif '.$current->orientasi->code
                .' ('.$current->orientasi->formattedDate(false).'). Gunakan Jadwalkan Ulang untuk memindahkan peserta.';
        }

        return null;
    }

    public function create(MagangOrientasiData $data, bool $publish = false): MagangOrientasi
    {
        return $this->transaction(function () use ($data, $publish) {
            $orientasi = MagangOrientasi::query()->create(array_merge($data->toArray(), [
                'code' => $this->numberGenerator->generate(),
                'status' => ($publish ? MagangOrientasiStatus::Scheduled : MagangOrientasiStatus::Draft)->value,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
                'scheduled_at' => $publish ? now() : null,
                'scheduled_by' => $publish ? Auth::id() : null,
            ]));

            $this->history->record($orientasi, MagangOrientasiEvent::Created, $orientasi->code, $this->describe($orientasi));

            if ($publish) {
                $this->history->record($orientasi, MagangOrientasiEvent::Scheduled, $orientasi->code);
            }

            return $orientasi;
        }, 'Jadwal orientasi magang dibuat', ['publish' => $publish]);
    }

    public function update(string $id, MagangOrientasiData $data): MagangOrientasi
    {
        return $this->transaction(function () use ($id, $data) {
            $orientasi = $this->repository->lockForUpdate($id);
            $this->assertEditable($orientasi, 'date');

            $previousSchedule = $this->describe($orientasi);
            $changes = $this->diff($orientasi, $data);

            if ($changes === []) {
                return $orientasi;
            }

            $orientasi->update(array_merge($data->toArray(), ['updated_by' => Auth::id()]));

            $this->history->record(
                $orientasi,
                MagangOrientasiEvent::Updated,
                collect(array_keys($changes))->map(fn ($field) => $this->fieldLabel($field))->implode(', '),
                $data->changeNote,
                changes: $changes,
            );

            if ($orientasi->status === MagangOrientasiStatus::Scheduled) {
                $rowIds = $orientasi->keikutsertaanAktif()->pluck('id')->all();
                $note = $data->changeNote;
                $this->afterCommit(function () use ($rowIds, $previousSchedule, $note) {
                    foreach ($this->freshRows($rowIds) as $row) {
                        $this->mailNotifier->sendOrientationUpdated($row, $previousSchedule, $note);
                    }
                });
            }

            return $orientasi;
        }, 'Jadwal orientasi magang diubah', ['orientasi_id' => $id]);
    }

    /**
     * Terbitkan jadwal draft (Draft → Terjadwal) dan kirim email ke seluruh peserta.
     */
    public function publish(string $id): MagangOrientasi
    {
        return $this->transaction(function () use ($id) {
            $orientasi = $this->repository->lockForUpdate($id);

            if ($orientasi->status !== MagangOrientasiStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Hanya jadwal berstatus Draft yang dapat diterbitkan.']);
            }

            $orientasi->update([
                'status' => MagangOrientasiStatus::Scheduled->value,
                'scheduled_at' => now(),
                'scheduled_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $this->history->record($orientasi, MagangOrientasiEvent::Scheduled, $orientasi->code);

            $rowIds = $orientasi->keikutsertaanAktif()->pluck('id')->all();
            $this->afterCommit(fn () => $this->notifyRows($rowIds, 'scheduled'));

            return $orientasi;
        }, 'Jadwal orientasi magang diterbitkan', ['orientasi_id' => $id]);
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
            $orientasi = $this->repository->lockForUpdate($id);

            if (! $orientasi->isActive()) {
                throw ValidationException::withMessages([
                    'peserta_ids' => 'Peserta hanya dapat ditambahkan pada jadwal berstatus Draft atau Terjadwal.',
                ]);
            }

            $pesertas = MagangPeserta::query()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $pesertas->load(['tagihanAktif', 'orientasiPeserta.orientasi']);

            $errors = [];

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);

                if (! $peserta) {
                    $errors[] = 'Peserta tidak ditemukan.';

                    continue;
                }

                if ($reason = $this->eligibilityReason($peserta, $orientasi)) {
                    $errors[] = $peserta->full_name.' ('.$peserta->registration_number.'): '.$reason;
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages(['peserta_ids' => $errors]);
            }

            $rowIds = [];

            foreach ($ids as $pesertaId) {
                $peserta = $pesertas->get($pesertaId);
                $row = MagangOrientasiPeserta::query()->create([
                    'orientasi_id' => $orientasi->id,
                    'peserta_id' => $peserta->id,
                    'attendance_status' => MagangKehadiranStatus::Pending->value,
                    'added_by' => Auth::id(),
                ]);
                $rowIds[] = $row->id;

                $this->history->record($orientasi, MagangOrientasiEvent::ParticipantAdded, $this->pesertaLabel($peserta), pesertaId: $peserta->id);
                $this->syncPesertaStatus($peserta->id);
            }

            if ($orientasi->status === MagangOrientasiStatus::Scheduled) {
                $this->afterCommit(fn () => $this->notifyRows($rowIds, 'scheduled'));
            }

            return count($rowIds);
        }, 'Peserta ditambahkan ke jadwal orientasi magang', ['orientasi_id' => $id, 'count' => count($ids)]);
    }

    public function removeParticipant(string $rowId, ?string $reason = null): MagangOrientasiPeserta
    {
        return $this->transaction(function () use ($rowId, $reason) {
            $row = MagangOrientasiPeserta::query()->lockForUpdate()->findOrFail($rowId);
            $orientasi = $this->repository->lockForUpdate($row->orientasi_id);

            if (! $orientasi->isActive()) {
                throw ValidationException::withMessages(['participant' => 'Peserta hanya dapat dikeluarkan dari jadwal berstatus Draft atau Terjadwal.']);
            }

            if (! $row->isActive()) {
                throw ValidationException::withMessages(['participant' => 'Peserta sudah tidak terdaftar pada jadwal ini.']);
            }

            $row->update([
                'removed_at' => now(),
                'removal_type' => MagangOrientasiPeserta::REMOVAL_REMOVED,
                'removal_reason' => filled($reason) ? $reason : null,
                'removed_by' => Auth::id(),
            ]);

            $peserta = $row->peserta()->firstOrFail();
            $this->history->record($orientasi, MagangOrientasiEvent::ParticipantRemoved, $this->pesertaLabel($peserta), $reason, $peserta->id);
            $this->syncPesertaStatus($peserta->id);

            return $row;
        }, 'Peserta dikeluarkan dari jadwal orientasi magang', ['row_id' => $rowId]);
    }

    public function recordAttendance(string $rowId, MagangKehadiranData $data): MagangOrientasiPeserta
    {
        if (! in_array($data->status, MagangKehadiranStatus::decisions(), true)) {
            throw ValidationException::withMessages(['status' => 'Pilih status kehadiran Hadir atau Tidak Hadir.']);
        }

        return $this->transaction(function () use ($rowId, $data) {
            $row = MagangOrientasiPeserta::query()->lockForUpdate()->findOrFail($rowId);
            $orientasi = $this->repository->lockForUpdate($row->orientasi_id);

            $this->assertAttendanceAllowed($orientasi);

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
                $orientasi,
                MagangOrientasiEvent::AttendanceRecorded,
                $this->pesertaLabel($peserta).' · '.$data->status->label(),
                collect([
                    $data->attendedAt ? 'Jam hadir: '.$data->attendedAt : null,
                    $data->notes,
                ])->filter()->implode("\n"),
                $peserta->id,
                $previous !== $data->status ? ['attendance_status' => ['from' => $previous->value, 'to' => $data->status->value]] : null,
            );

            return $row;
        }, 'Kehadiran orientasi magang dicatat', ['row_id' => $rowId, 'status' => $data->status->value]);
    }

    /**
     * Tandai seluruh peserta yang belum diisi sebagai Hadir.
     */
    public function markRemainingPresent(string $id): int
    {
        return $this->transaction(function () use ($id) {
            $orientasi = $this->repository->lockForUpdate($id);
            $this->assertAttendanceAllowed($orientasi);

            $rows = $orientasi->keikutsertaanAktif()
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
                    $orientasi,
                    MagangOrientasiEvent::AttendanceRecorded,
                    ($row->peserta ? $this->pesertaLabel($row->peserta).' · ' : '').MagangKehadiranStatus::Present->label(),
                    pesertaId: $row->peserta_id,
                );
            }

            return $rows->count();
        }, 'Kehadiran orientasi magang ditandai hadir', ['orientasi_id' => $id]);
    }

    public function complete(string $id): MagangOrientasi
    {
        return $this->transaction(function () use ($id) {
            $orientasi = $this->repository->lockForUpdate($id);

            if ($orientasi->status !== MagangOrientasiStatus::Scheduled) {
                throw ValidationException::withMessages(['status' => 'Hanya jadwal berstatus Terjadwal yang dapat diselesaikan.']);
            }

            if ($orientasi->date->isFuture()) {
                throw ValidationException::withMessages(['status' => 'Orientasi belum dapat diselesaikan sebelum tanggal pelaksanaan.']);
            }

            $rows = $orientasi->keikutsertaanAktif()->get();

            if ($rows->isEmpty()) {
                throw ValidationException::withMessages(['status' => 'Belum ada peserta pada jadwal ini.']);
            }

            if ($rows->contains(fn (MagangOrientasiPeserta $row) => $row->attendance() === MagangKehadiranStatus::Pending)) {
                throw ValidationException::withMessages(['status' => 'Masih terdapat peserta yang belum memiliki status kehadiran.']);
            }

            $orientasi->update([
                'status' => MagangOrientasiStatus::Completed->value,
                'completed_at' => now(),
                'completed_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $present = $rows->filter(fn (MagangOrientasiPeserta $row) => $row->attendance() === MagangKehadiranStatus::Present)->count();
            $this->history->record(
                $orientasi,
                MagangOrientasiEvent::Completed,
                $orientasi->code,
                'Hadir: '.$present.' · Tidak Hadir: '.($rows->count() - $present),
            );

            foreach ($rows as $row) {
                $this->syncPesertaStatus($row->peserta_id);
            }

            return $orientasi;
        }, 'Orientasi magang diselesaikan', ['orientasi_id' => $id]);
    }

    public function cancel(string $id, string $reason): MagangOrientasi
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return $this->transaction(function () use ($id, $reason) {
            $orientasi = $this->repository->lockForUpdate($id);

            if (! $orientasi->isActive()) {
                throw ValidationException::withMessages(['reason' => 'Jadwal berstatus "'.$orientasi->status->label().'" tidak dapat dibatalkan.']);
            }

            $wasScheduled = $orientasi->status === MagangOrientasiStatus::Scheduled;

            $orientasi->update([
                'status' => MagangOrientasiStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancellation_reason' => $reason,
                'updated_by' => Auth::id(),
            ]);

            $this->history->record($orientasi, MagangOrientasiEvent::Cancelled, $orientasi->code, $reason);

            $rows = $orientasi->keikutsertaanAktif()->get();

            foreach ($rows as $row) {
                $this->syncPesertaStatus($row->peserta_id);
            }

            if ($wasScheduled) {
                $rowIds = $rows->pluck('id')->all();
                $this->afterCommit(function () use ($rowIds, $reason) {
                    foreach ($this->freshRows($rowIds) as $row) {
                        $this->mailNotifier->sendOrientationCancelled($row, $reason);
                    }
                });
            }

            return $orientasi;
        }, 'Jadwal orientasi magang dibatalkan', ['orientasi_id' => $id]);
    }

    /**
     * Pindahkan peserta ke jadwal lain. Dari jadwal aktif: keikutsertaan lama ditandai dijadwalkan ulang.
     * Dari jadwal selesai (Tidak Hadir) atau dibatalkan: keikutsertaan lama tetap sebagai riwayat.
     */
    public function reschedule(string $rowId, string $targetId, ?string $reason = null): MagangOrientasiPeserta
    {
        return $this->transaction(function () use ($rowId, $targetId, $reason) {
            $row = MagangOrientasiPeserta::query()->lockForUpdate()->findOrFail($rowId);
            $source = $this->repository->lockForUpdate($row->orientasi_id);

            if (! $row->isActive()) {
                throw ValidationException::withMessages(['target_orientasi_id' => 'Keikutsertaan ini sudah dipindahkan/dikeluarkan.']);
            }

            if ($source->status === MagangOrientasiStatus::Completed && $row->attendance() !== MagangKehadiranStatus::Absent) {
                throw ValidationException::withMessages(['target_orientasi_id' => 'Hanya peserta Tidak Hadir yang dapat dijadwalkan ulang dari orientasi yang sudah selesai.']);
            }

            if ($targetId === $source->id) {
                throw ValidationException::withMessages(['target_orientasi_id' => 'Pilih jadwal orientasi yang berbeda.']);
            }

            $target = $this->repository->lockForUpdate($targetId);

            if (! $target->isActive()) {
                throw ValidationException::withMessages(['target_orientasi_id' => 'Jadwal tujuan harus berstatus Draft atau Terjadwal.']);
            }

            $peserta = MagangPeserta::query()->lockForUpdate()->findOrFail($row->peserta_id);
            $peserta->load(['tagihanAktif', 'orientasiPeserta.orientasi']);

            if ($message = $this->eligibilityReason($peserta, $target, $row->id)) {
                throw ValidationException::withMessages(['target_orientasi_id' => $message]);
            }

            if ($source->isActive()) {
                $row->update([
                    'removed_at' => now(),
                    'removal_type' => MagangOrientasiPeserta::REMOVAL_RESCHEDULED,
                    'removal_reason' => trim('Dijadwalkan ulang ke '.$target->code.'. '.($reason ?? '')),
                    'removed_by' => Auth::id(),
                ]);
            }

            $newRow = MagangOrientasiPeserta::query()->create([
                'orientasi_id' => $target->id,
                'peserta_id' => $peserta->id,
                'attendance_status' => MagangKehadiranStatus::Pending->value,
                'added_by' => Auth::id(),
                'rescheduled_from_id' => $row->id,
            ]);

            $label = $this->pesertaLabel($peserta);
            $this->history->record($source, MagangOrientasiEvent::ParticipantRescheduled, $label.' → '.$target->code, $reason, $peserta->id);
            $this->history->record($target, MagangOrientasiEvent::ParticipantRescheduled, $label.' ← '.$source->code, $reason, $peserta->id);
            $this->syncPesertaStatus($peserta->id);

            if ($target->status === MagangOrientasiStatus::Scheduled) {
                $newRowId = $newRow->id;
                $previous = $source->code.' · '.$this->describe($source);
                $this->afterCommit(function () use ($newRowId, $previous) {
                    foreach ($this->freshRows([$newRowId]) as $fresh) {
                        $this->mailNotifier->sendOrientationRescheduled($fresh, $previous);
                    }
                });
            }

            return $newRow;
        }, 'Peserta orientasi magang dijadwalkan ulang', ['row_id' => $rowId, 'target_id' => $targetId]);
    }

    /**
     * Hitung ulang status orientasi peserta dari seluruh keikutsertaan aktif.
     */
    public function syncPesertaStatus(string $pesertaId): void
    {
        $peserta = MagangPeserta::query()->find($pesertaId);

        if (! $peserta) {
            return;
        }

        $rows = MagangOrientasiPeserta::query()
            ->with('orientasi')
            ->where('peserta_id', $pesertaId)
            ->whereNull('removed_at')
            ->get()
            ->filter(fn (MagangOrientasiPeserta $row) => $row->orientasi !== null);

        $completed = $rows
            ->filter(fn (MagangOrientasiPeserta $row) => $row->orientasi->status === MagangOrientasiStatus::Completed
                && $row->attendance() === MagangKehadiranStatus::Present)
            ->sortBy(fn (MagangOrientasiPeserta $row) => $row->orientasi->completed_at)
            ->first();

        $status = match (true) {
            $completed !== null => MagangPesertaOrientasiStatus::Completed,
            $rows->contains(fn (MagangOrientasiPeserta $row) => $row->orientasi->isActive()) => MagangPesertaOrientasiStatus::Scheduled,
            $rows->contains(fn (MagangOrientasiPeserta $row) => $row->orientasi->status === MagangOrientasiStatus::Completed
                && $row->attendance() === MagangKehadiranStatus::Absent) => MagangPesertaOrientasiStatus::Absent,
            default => MagangPesertaOrientasiStatus::NotScheduled,
        };

        $peserta->update([
            'orientation_status' => $status->value,
            'orientation_completed_at' => $completed?->orientasi->completed_at,
        ]);
    }

    protected function assertEditable(MagangOrientasi $orientasi, string $field): void
    {
        if (! $orientasi->isEditable()) {
            throw ValidationException::withMessages([
                $field => 'Jadwal berstatus "'.$orientasi->status->label().'" tidak dapat diubah.',
            ]);
        }
    }

    protected function assertAttendanceAllowed(MagangOrientasi $orientasi): void
    {
        $message = match (true) {
            $orientasi->status === MagangOrientasiStatus::Draft => 'Terbitkan jadwal terlebih dahulu sebelum mencatat kehadiran.',
            $orientasi->status === MagangOrientasiStatus::Completed => 'Orientasi sudah diselesaikan; kehadiran tidak dapat diubah.',
            $orientasi->status === MagangOrientasiStatus::Cancelled => 'Jadwal orientasi sudah dibatalkan.',
            $orientasi->date->isFuture() => 'Kehadiran dapat dicatat mulai tanggal pelaksanaan orientasi.',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    /**
     * @return array<string, array{from: ?string, to: ?string}>
     */
    protected function diff(MagangOrientasi $orientasi, MagangOrientasiData $data): array
    {
        $current = [
            'title' => $orientasi->title,
            'date' => $orientasi->date?->format('Y-m-d'),
            'start_time' => $orientasi->startTime(),
            'end_time' => $orientasi->endTime(),
            'location' => $orientasi->location,
            'notes' => $orientasi->notes,
        ];

        $changes = [];

        foreach (self::SCHEDULE_FIELDS as $field) {
            $from = filled($current[$field]) ? (string) $current[$field] : null;
            $to = filled($data->toArray()[$field]) ? (string) $data->toArray()[$field] : null;

            if ($from !== $to) {
                $changes[$field] = ['from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    protected function fieldLabel(string $field): string
    {
        return match ($field) {
            'title' => 'Judul',
            'date' => 'Tanggal',
            'start_time' => 'Waktu mulai',
            'end_time' => 'Waktu selesai',
            'location' => 'Lokasi',
            'notes' => 'Catatan',
            default => $field,
        };
    }

    protected function describe(MagangOrientasi $orientasi): string
    {
        return $orientasi->formattedDate().', '.$orientasi->timeRange().' · '.$orientasi->location;
    }

    protected function pesertaLabel(MagangPeserta $peserta): string
    {
        return $peserta->full_name.' ('.$peserta->registration_number.')';
    }

    /**
     * @param  list<string>  $rowIds
     * @return Collection<int, MagangOrientasiPeserta>
     */
    protected function freshRows(array $rowIds): Collection
    {
        if ($rowIds === []) {
            return collect();
        }

        return MagangOrientasiPeserta::query()
            ->with(['orientasi', 'peserta.suratMasuk.campus', 'peserta.studyProgram'])
            ->whereIn('id', $rowIds)
            ->get();
    }

    /**
     * @param  list<string>  $rowIds
     */
    protected function notifyRows(array $rowIds, string $type): void
    {
        foreach ($this->freshRows($rowIds) as $row) {
            if ($type === 'scheduled') {
                $this->mailNotifier->sendOrientationScheduled($row);
            }
        }
    }
}
