<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangSeminarRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarHistory;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Models\Master\StudyProgram;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Daftar seminar berbasis peserta: peserta yang penilaian akhirnya selesai atau sudah memiliki pilihan seminar.
 */
class MagangSeminarRepository implements MagangSeminarRepositoryInterface
{
    public const FILTER_NOT_CHOSEN = 'not_chosen';

    public const FILTER_READY_LETTER = 'ready_letter';

    public function paginatePeserta(array $params = []): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];
        $search = $params['search'] ?? null;

        $query = $this->baseQuery()
            ->select('magang_peserta.*')
            ->with([
                'suratMasuk:id,campus_id,letter_number',
                'suratMasuk.campus:id,name',
                'studyProgram:id,name',
                'penilaianAkhir.predikat',
                'seminarAktif.keikutsertaan.jadwal',
            ]);

        if (filled($search)) {
            $query->where(fn (Builder $q) => $q
                ->search($search)
                ->orWhereHas('seminarJadwalPeserta.jadwal', fn (Builder $jadwal) => $jadwal->where('code', 'like', "%{$search}%")));
        }

        if (! empty($filters['campus_id'])) {
            $query->whereHas('suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        $query->when($filters['study_program_id'] ?? null, fn (Builder $q, $value) => $q->where('magang_peserta.study_program_id', $value))
            ->when($filters['period_number'] ?? null, fn (Builder $q, $value) => $q->whereHas('penempatan', fn (Builder $p) => $p->valid()->where('magang_penempatan.period_number', (int) $value)))
            ->when($filters['date'] ?? null, fn (Builder $q, $value) => $q->where(fn (Builder $inner) => $inner
                ->whereHas('seminarAktif', fn (Builder $p) => $p->whereDate('submitted_at', $value))
                ->orWhereHas('seminarJadwalPeserta', fn (Builder $row) => $row->whereNull('removed_at')
                    ->whereHas('jadwal', fn (Builder $jadwal) => $jadwal->whereDate('date', $value)))));

        if (! empty($params['status'])) {
            $this->applyStatusFilter($query, (string) $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'registration_number');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, ['registration_number', 'full_name'], true) ? $sort : 'registration_number';

        return $query->orderBy("magang_peserta.{$sort}", $direction)
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function summary(): array
    {
        $count = fn (string $status) => $this->applyStatusFilter($this->baseQuery(), $status)->count();

        return [
            'total' => $this->baseQuery()->count(),
            'submissions' => MagangSeminarPengajuan::query()
                ->where('is_current', true)
                ->where('option', MagangSeminarPengajuan::OPTION_YES)
                ->whereHas('peserta')
                ->count(),
            'not_chosen' => $count(self::FILTER_NOT_CHOSEN),
            'ready_letter' => $count(self::FILTER_READY_LETTER),
        ] + collect(MagangSeminarStatus::cases())->mapWithKeys(fn (MagangSeminarStatus $status) => [$status->value => $count($status->value)])->all();
    }

    public function findPengajuanDetailed(string $id): MagangSeminarPengajuan
    {
        return MagangSeminarPengajuan::query()
            ->with([
                'peserta.suratMasuk.campus',
                'peserta.suratMasuk.portalUser',
                'peserta.studyProgram',
                'peserta.educationLevel',
                'peserta.penilaianAkhir.predikat',
                'peserta.seminarAktif',
                'chooser',
                'submitter',
                'approver',
                'rejecter',
                'revisionRequester',
                'keikutsertaan.jadwal',
                'keikutsertaan.recorder',
            ])
            ->findOrFail($id);
    }

    public function findPesertaDetailed(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()
            ->with([
                'suratMasuk.campus',
                'studyProgram',
                'educationLevel',
                'penilaianAkhir.predikat',
                'seminarAktif.keikutsertaan.jadwal',
                'seminarAktif.chooser',
                'seminarAktif.approver',
                'seminarAktif.rejecter',
                'seminarAktif.revisionRequester',
                'seminarPengajuan',
            ])
            ->findOrFail($pesertaId);
    }

    public function lockPeserta(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()->lockForUpdate()->findOrFail($pesertaId);
    }

    public function lockCurrentPengajuan(string $pesertaId): ?MagangSeminarPengajuan
    {
        return MagangSeminarPengajuan::query()
            ->where('peserta_id', $pesertaId)
            ->where('is_current', true)
            ->lockForUpdate()
            ->first();
    }

    public function lockPengajuan(string $id): MagangSeminarPengajuan
    {
        return MagangSeminarPengajuan::query()->lockForUpdate()->findOrFail($id);
    }

    public function studyProgramOptions(): Collection
    {
        return StudyProgram::query()
            ->select(['id', 'name'])
            ->whereIn('id', $this->baseQuery()->whereNotNull('study_program_id')->select('study_program_id'))
            ->orderBy('name')
            ->get();
    }

    public function pesertaHistories(string $pesertaId): Collection
    {
        return MagangSeminarHistory::query()
            ->with(['actor', 'jadwal'])
            ->where('peserta_id', $pesertaId)
            ->orderBy('occurred_at')
            ->orderBy('created_at')
            ->get();
    }

    protected function baseQuery(): Builder
    {
        return MagangPeserta::query()
            ->where(fn (Builder $q) => $q
                ->whereHas('penilaianAkhir', fn (Builder $p) => $p->where('status', MagangPenilaianAkhirStatus::Completed->value))
                ->orWhereHas('seminarPengajuan'));
    }

    protected function applyStatusFilter(Builder $query, string $status): Builder
    {
        $current = fn (array $statuses) => fn (Builder $p) => $p->whereIn('status', $statuses);

        return match (true) {
            $status === self::FILTER_NOT_CHOSEN => $query->whereDoesntHave('seminarAktif')
                ->whereHas('penilaianAkhir', fn (Builder $p) => $p->where('status', MagangPenilaianAkhirStatus::Completed->value)),
            $status === self::FILTER_READY_LETTER => $query
                ->whereHas('penilaianAkhir', fn (Builder $p) => $p->where('status', MagangPenilaianAkhirStatus::Completed->value))
                ->whereHas('seminarAktif', $current([MagangSeminarStatus::NotParticipating->value, MagangSeminarStatus::Completed->value])),
            MagangSeminarStatus::tryFrom($status) !== null => $query->whereHas('seminarAktif', $current([$status])),
            default => $query,
        };
    }

    /**
     * @return list<string>
     */
    public static function statusFilters(): array
    {
        return array_merge(
            [self::FILTER_NOT_CHOSEN, self::FILTER_READY_LETTER],
            array_map(fn (MagangSeminarStatus $status) => $status->value, MagangSeminarStatus::cases()),
        );
    }
}
