<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangSeminarRepositoryInterface;
use App\DTOs\Magang\MagangSeminarDecisionData;
use App\DTOs\Magang\MagangSeminarPengajuanData;
use App\Models\Magang\MagangPeserta;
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
 * Seminar magang (OPSIONAL) setelah Penilaian Akhir selesai: pilihan Ya/Tidak, pengajuan, dan verifikasi.
 *
 * Seminar tidak pernah menjadi syarat wajib Surat Keterangan Selesai: peserta siap bila penilaian akhir selesai
 * dan seminar berstatus Tidak Mengikuti atau Selesai. Riwayat pilihan/pengajuan tidak dihapus.
 */
class MagangSeminarService extends BaseService
{
    use RunsAfterCommit;

    public const NOT_FINAL_MESSAGE = 'Seminar belum dapat diajukan karena penilaian akhir magang belum selesai.';

    public function __construct(
        protected MagangSeminarRepositoryInterface $repository,
        protected MagangSeminarHistoryRecorder $history,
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
     * @return array<string, int>
     */
    public function summary(): array
    {
        return $this->repository->summary();
    }

    public function studyProgramOptions(): Collection
    {
        return $this->repository->studyProgramOptions();
    }

    public function findPengajuan(string $id): MagangSeminarPengajuan
    {
        return $this->repository->findPengajuanDetailed($id);
    }

    public function findPeserta(string $pesertaId): MagangPeserta
    {
        return $this->repository->findPesertaDetailed($pesertaId);
    }

    public function histories(string $pesertaId): Collection
    {
        return $this->repository->pesertaHistories($pesertaId);
    }

    /**
     * Pilihan yang masih dapat diambil: belum memilih (Ya/Tidak), Tidak Mengikuti → Ya,
     * Ditolak → Tidak (dan Ya bila pengajuan ulang diizinkan). Membutuhkan relasi penilaianAkhir dan seminarAktif.
     *
     * @return list<string>
     */
    public function availableOptions(MagangPeserta $peserta): array
    {
        if (! $peserta->hasCompletedFinalAssessment()) {
            return [];
        }

        $allowResubmit = (bool) config('diklat.magang.seminar.allow_resubmission_after_rejection', false);

        return match ($peserta->seminarAktif?->status) {
            null => [MagangSeminarPengajuan::OPTION_YES, MagangSeminarPengajuan::OPTION_NO],
            MagangSeminarStatus::NotParticipating => [MagangSeminarPengajuan::OPTION_YES],
            MagangSeminarStatus::Rejected => $allowResubmit
                ? [MagangSeminarPengajuan::OPTION_YES, MagangSeminarPengajuan::OPTION_NO]
                : [MagangSeminarPengajuan::OPTION_NO],
            default => [],
        };
    }

    /**
     * Catat pilihan seminar. Ya → pengajuan baru berstatus Diajukan; Tidak → Tidak Mengikuti (tanpa pengajuan/jadwal).
     * Pilihan sebelumnya tetap tersimpan sebagai riwayat (is_current = false).
     */
    public function choose(string $pesertaId, string $option, ?MagangSeminarPengajuanData $data = null): MagangSeminarPengajuan
    {
        if (! in_array($option, [MagangSeminarPengajuan::OPTION_YES, MagangSeminarPengajuan::OPTION_NO], true)) {
            throw ValidationException::withMessages(['option' => 'Pilihan seminar tidak valid.']);
        }

        $participate = $option === MagangSeminarPengajuan::OPTION_YES;

        if ($participate && blank($data?->title)) {
            throw ValidationException::withMessages(['title' => 'Judul seminar wajib diisi.']);
        }

        return $this->transaction(function () use ($pesertaId, $option, $participate, $data) {
            $peserta = $this->repository->lockPeserta($pesertaId);
            $peserta->load(['penilaianAkhir', 'seminarAktif']);

            if (! $peserta->hasCompletedFinalAssessment()) {
                throw ValidationException::withMessages(['option' => self::NOT_FINAL_MESSAGE]);
            }

            $current = $this->repository->lockCurrentPengajuan($peserta->id);
            $peserta->setRelation('seminarAktif', $current);

            if (! in_array($option, $this->availableOptions($peserta), true)) {
                throw ValidationException::withMessages([
                    'option' => $current
                        ? 'Pilihan seminar tidak dapat diubah karena status seminar saat ini "'.$current->status->label().'".'
                        : 'Pilihan seminar tidak valid.',
                ]);
            }

            $current?->update(['is_current' => false, 'updated_by' => Auth::id()]);

            $now = now();
            $pengajuan = MagangSeminarPengajuan::query()->create([
                'peserta_id' => $peserta->id,
                'is_current' => true,
                'option' => $option,
                'status' => ($participate ? MagangSeminarStatus::Submitted : MagangSeminarStatus::NotParticipating)->value,
                'title' => $participate ? $data?->title : null,
                'notes' => $participate ? $data?->notes : null,
                'chosen_at' => $now,
                'chosen_by' => Auth::id(),
                'submitted_at' => $participate ? $now : null,
                'submitted_by' => $participate ? Auth::id() : null,
                'updated_by' => Auth::id(),
            ]);

            $this->history->record(
                MagangSeminarEvent::OptionChosen,
                $peserta->id,
                $pengajuan->id,
                subject: $participate ? 'Ya, mengikuti seminar' : 'Tidak mengikuti seminar',
                notes: $current ? 'Pilihan sebelumnya: '.$current->status->label().'.' : null,
            );

            if ($participate) {
                $this->history->record(MagangSeminarEvent::Submitted, $peserta->id, $pengajuan->id, subject: $pengajuan->title, notes: $pengajuan->notes);
                $pengajuanId = $pengajuan->id;
                $this->afterCommit(fn () => $this->mailNotifier->sendSeminarSubmitted($this->freshPengajuan($pengajuanId)));
            }

            return $pengajuan;
        }, 'Pilihan seminar magang dicatat', ['peserta_id' => $pesertaId, 'option' => $option]);
    }

    /**
     * Ubah judul/catatan sebelum diverifikasi; bila berstatus Perlu Revisi, pengajuan diajukan ulang (kembali Diajukan).
     */
    public function save(string $pengajuanId, MagangSeminarPengajuanData $data): MagangSeminarPengajuan
    {
        if (blank($data->title)) {
            throw ValidationException::withMessages(['title' => 'Judul seminar wajib diisi.']);
        }

        return $this->transaction(function () use ($pengajuanId, $data) {
            $pengajuan = $this->repository->lockPengajuan($pengajuanId);

            if (! $pengajuan->is_current || ! $pengajuan->isEditable()) {
                throw ValidationException::withMessages([
                    'title' => 'Pengajuan seminar berstatus "'.$pengajuan->status->label().'" tidak dapat diubah.',
                ]);
            }

            $changes = [];

            foreach (['title' => $data->title, 'notes' => $data->notes] as $field => $value) {
                if ((string) $pengajuan->{$field} !== (string) $value) {
                    $changes[$field] = ['from' => $pengajuan->{$field}, 'to' => $value];
                }
            }

            if ($pengajuan->status === MagangSeminarStatus::RevisionRequired) {
                $pengajuan->update([
                    'title' => $data->title,
                    'notes' => $data->notes,
                    'status' => MagangSeminarStatus::Submitted->value,
                    'submitted_at' => now(),
                    'submitted_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                $this->history->record(MagangSeminarEvent::Resubmitted, $pengajuan->peserta_id, $pengajuan->id, subject: $pengajuan->title, notes: $pengajuan->notes, changes: $changes);
                $id = $pengajuan->id;
                $this->afterCommit(fn () => $this->mailNotifier->sendSeminarSubmitted($this->freshPengajuan($id)));

                return $pengajuan;
            }

            if ($changes === []) {
                return $pengajuan;
            }

            $pengajuan->update(['title' => $data->title, 'notes' => $data->notes, 'updated_by' => Auth::id()]);
            $this->history->record(MagangSeminarEvent::Updated, $pengajuan->peserta_id, $pengajuan->id, subject: $pengajuan->title, changes: $changes);

            return $pengajuan;
        }, 'Pengajuan seminar magang disimpan', ['pengajuan_id' => $pengajuanId]);
    }

    /**
     * Verifikasi pengajuan berstatus Diajukan: Setujui, Minta Revisi (catatan wajib), atau Tolak (alasan wajib).
     */
    public function decide(string $pengajuanId, MagangSeminarDecisionData $data): MagangSeminarPengajuan
    {
        if (! in_array($data->decision, MagangSeminarDecisionData::decisions(), true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan verifikasi tidak valid.']);
        }

        if ($data->decision === MagangSeminarDecisionData::REVISION && blank($data->notes)) {
            throw ValidationException::withMessages(['notes' => 'Catatan revisi wajib diisi.']);
        }

        if ($data->decision === MagangSeminarDecisionData::REJECT && blank($data->notes)) {
            throw ValidationException::withMessages(['notes' => 'Alasan penolakan wajib diisi.']);
        }

        return $this->transaction(function () use ($pengajuanId, $data) {
            $pengajuan = $this->repository->lockPengajuan($pengajuanId);

            if (! $pengajuan->is_current || $pengajuan->status !== MagangSeminarStatus::Submitted) {
                throw ValidationException::withMessages([
                    'decision' => 'Hanya pengajuan berstatus Diajukan yang dapat diverifikasi (status saat ini: '.$pengajuan->status->label().').',
                ]);
            }

            $id = $pengajuan->id;
            $notes = (string) $data->notes;

            match ($data->decision) {
                MagangSeminarDecisionData::APPROVE => $pengajuan->update([
                    'status' => MagangSeminarStatus::Approved->value,
                    'approved_at' => now(),
                    'approved_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]),
                MagangSeminarDecisionData::REVISION => $pengajuan->update([
                    'status' => MagangSeminarStatus::RevisionRequired->value,
                    'revision_notes' => $notes,
                    'revision_count' => (int) $pengajuan->revision_count + 1,
                    'revision_requested_at' => now(),
                    'revision_requested_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]),
                default => $pengajuan->update([
                    'status' => MagangSeminarStatus::Rejected->value,
                    'rejection_reason' => $notes,
                    'rejected_at' => now(),
                    'rejected_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]),
            };

            [$event, $mail] = match ($data->decision) {
                MagangSeminarDecisionData::APPROVE => [MagangSeminarEvent::Approved, fn () => $this->mailNotifier->sendSeminarApproved($this->freshPengajuan($id))],
                MagangSeminarDecisionData::REVISION => [MagangSeminarEvent::RevisionRequested, fn () => $this->mailNotifier->sendSeminarRevisionRequired($this->freshPengajuan($id), $notes)],
                default => [MagangSeminarEvent::Rejected, fn () => $this->mailNotifier->sendSeminarRejected($this->freshPengajuan($id), $notes)],
            };

            $this->history->record($event, $pengajuan->peserta_id, $pengajuan->id, subject: $pengajuan->title, notes: $data->notes);
            $this->afterCommit($mail);

            return $pengajuan;
        }, 'Pengajuan seminar magang diverifikasi', ['pengajuan_id' => $pengajuanId, 'decision' => $data->decision]);
    }

    /**
     * Kesiapan tahap Surat Keterangan Selesai: penilaian akhir selesai DAN seminar Tidak Mengikuti / Selesai.
     * Membutuhkan relasi penilaianAkhir dan seminarAktif.
     *
     * @return array{ready: bool, label: string, color: string, reason: ?string}
     */
    public function completionReadiness(MagangPeserta $peserta): array
    {
        $pengajuan = $peserta->seminarAktif;

        $reason = match (true) {
            ! $peserta->hasCompletedFinalAssessment() => 'Penilaian akhir magang belum selesai.',
            $pengajuan === null => 'Peserta belum menentukan pilihan seminar.',
            ! $pengajuan->status->isFinishedForCompletion() => 'Seminar masih berstatus "'.$pengajuan->status->label().'".',
            default => null,
        };

        return $reason === null
            ? ['ready' => true, 'label' => 'Siap Surat Keterangan Selesai', 'color' => 'success', 'reason' => null]
            : ['ready' => false, 'label' => 'Belum Siap', 'color' => 'gray', 'reason' => $reason];
    }

    /**
     * Ringkasan kartu SEMINAR: pilihan, status, jadwal, kehadiran. Membutuhkan relasi seminarAktif.keikutsertaan.jadwal.
     *
     * @return array{option: string, status: string, color: string, code: ?string, date: ?string, time: ?string, location: ?string, attendance: ?string, attendance_color: string, row: ?MagangSeminarJadwalPeserta}
     */
    public function card(MagangPeserta $peserta): array
    {
        $pengajuan = $peserta->seminarAktif;
        $row = $pengajuan?->isParticipating() ? $pengajuan->currentKeikutsertaan() : null;
        $jadwal = $row?->jadwal;
        $attendance = $row && $jadwal && $jadwal->status !== MagangSeminarJadwalStatus::Draft ? $row->attendance() : null;

        return [
            'option' => match (true) {
                $pengajuan === null => $peserta->hasCompletedFinalAssessment() ? 'Belum memilih' : '—',
                default => $pengajuan->isParticipating() ? 'Ya' : 'Tidak',
            },
            'status' => $pengajuan?->status->label() ?? ($peserta->hasCompletedFinalAssessment() ? 'Belum Memilih' : 'Menunggu Penilaian Akhir'),
            'color' => $pengajuan?->status->color() ?? 'gray',
            'code' => $jadwal?->code,
            'date' => $jadwal?->formattedDate(),
            'time' => $jadwal?->timeRange(),
            'location' => $jadwal?->location,
            'attendance' => $attendance?->label(),
            'attendance_color' => $attendance?->color() ?? 'gray',
            'row' => $row,
        ];
    }

    /**
     * Timeline seminar. Alur Ya: Penilaian Akhir → Memilih Seminar → Pengajuan → Disetujui → Dijadwalkan → Dilaksanakan
     * → Selesai → Siap Surat. Alur Tidak: Penilaian Akhir → Tidak Mengikuti → Siap Surat.
     *
     * @return list<array{title: string, description: ?string, time: ?string, status: string}>
     */
    public function timeline(MagangPeserta $peserta): array
    {
        $final = $peserta->hasCompletedFinalAssessment();
        $pengajuan = $peserta->seminarAktif;
        $ready = $this->completionReadiness($peserta)['ready'];
        $time = fn ($value) => $value?->translatedFormat('d M Y H:i');
        $step = fn (string $title, string $status, ?string $description = null, ?string $at = null) => [
            'title' => $title, 'description' => $description, 'time' => $at, 'status' => $status,
        ];

        $items = [$step(
            'Penilaian Akhir Selesai',
            $final ? 'completed' : 'current',
            $final ? 'Hasil: '.$peserta->penilaianAkhir->resultLabel() : 'Penilaian akhir belum difinalisasi.',
            $time($peserta->penilaianAkhir?->finalized_at),
        )];

        $readyStep = $step(
            'Siap Surat Keterangan Selesai',
            $ready ? 'completed' : 'pending',
            $ready ? 'Proses dapat dilanjutkan ke Surat Keterangan Selesai Magang.' : null,
        );

        if (! $pengajuan) {
            $items[] = $step('Memilih Seminar', $final ? 'current' : 'pending', $final ? 'Menunggu pilihan: ikut seminar atau tidak (opsional).' : null);
            $items[] = $readyStep;

            return $items;
        }

        if (! $pengajuan->isParticipating()) {
            $items[] = $step('Tidak Mengikuti Seminar', 'completed', 'Dipilih oleh '.($pengajuan->chooser?->name ?? '-').'.', $time($pengajuan->chosen_at));
            $items[] = $readyStep;

            return $items;
        }

        $status = $pengajuan->status;
        $row = $pengajuan->currentKeikutsertaan();
        $jadwal = $row?->jadwal;
        $held = $jadwal?->status === MagangSeminarJadwalStatus::Completed;
        $approvedStates = [MagangSeminarStatus::Approved, MagangSeminarStatus::Scheduled, MagangSeminarStatus::Completed, MagangSeminarStatus::Absent];

        $items[] = $step('Memilih Seminar', 'completed', 'Ya, mengikuti seminar.', $time($pengajuan->chosen_at));
        $items[] = $step(
            'Pengajuan Seminar',
            $status === MagangSeminarStatus::RevisionRequired ? 'current' : 'completed',
            $status === MagangSeminarStatus::RevisionRequired
                ? 'Perlu revisi: '.$pengajuan->revision_notes
                : '“'.$pengajuan->title.'”'.($pengajuan->revision_count > 0 ? ' · revisi '.$pengajuan->revision_count.'x' : ''),
            $time($pengajuan->submitted_at),
        );

        $items[] = match (true) {
            $status === MagangSeminarStatus::Rejected => $step('Ditolak', 'current', 'Alasan: '.$pengajuan->rejection_reason, $time($pengajuan->rejected_at)),
            in_array($status, $approvedStates, true) => $step('Disetujui', 'completed', null, $time($pengajuan->approved_at)),
            $status === MagangSeminarStatus::Submitted => $step('Disetujui', 'current', 'Menunggu verifikasi petugas DIKLAT.'),
            default => $step('Disetujui', 'pending'),
        };

        $items[] = match (true) {
            $jadwal !== null && in_array($status, [MagangSeminarStatus::Scheduled, MagangSeminarStatus::Completed, MagangSeminarStatus::Absent], true) => $step(
                'Dijadwalkan',
                'completed',
                $jadwal->code.' · '.$jadwal->formattedDate().', '.$jadwal->timeRange().' · '.$jadwal->location,
                $time($row->created_at),
            ),
            $status === MagangSeminarStatus::Approved => $step('Dijadwalkan', 'current', 'Menunggu penjadwalan seminar.'),
            default => $step('Dijadwalkan', 'pending'),
        };

        $items[] = match (true) {
            $held && $row->attendance() === MagangKehadiranStatus::Present => $step('Dilaksanakan', 'completed', 'Hadir'.($row->attendedTime() ? ' pukul '.$row->attendedTime() : '').'.', $time($jadwal->completed_at)),
            $held && $status === MagangSeminarStatus::Absent => $step('Dilaksanakan', 'current', 'Tidak hadir — dapat dijadwalkan ulang.', $time($jadwal->completed_at)),
            $status === MagangSeminarStatus::Scheduled => $step('Dilaksanakan', 'current', 'Menunggu pelaksanaan seminar.'),
            default => $step('Dilaksanakan', 'pending'),
        };

        $items[] = $step('Seminar Selesai', $status === MagangSeminarStatus::Completed ? 'completed' : 'pending', null, $time($pengajuan->completed_at));
        $items[] = $readyStep;

        return $items;
    }

    protected function freshPengajuan(string $id): MagangSeminarPengajuan
    {
        return MagangSeminarPengajuan::query()
            ->with(['peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram'])
            ->findOrFail($id);
    }
}
