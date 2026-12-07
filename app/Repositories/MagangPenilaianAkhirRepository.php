<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangPenilaianAkhirRepositoryInterface;
use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\StudyProgram;
use App\Support\Enums\MagangPemantauanStatus;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Daftar penilaian akhir berbasis peserta. Kesiapan dihitung dari SELURUH periode valid (bukan hanya yang aktif):
 * siap bila setiap periode valid sudah berakhir dan lembar pemantauannya berstatus Selesai.
 */
class MagangPenilaianAkhirRepository implements MagangPenilaianAkhirRepositoryInterface
{
    public const STATUS_FILTERS = ['not_ready', 'ready', 'in_progress', 'completed'];

    public function paginatePeserta(array $params = []): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];

        $query = $this->baseQuery()
            ->select('magang_peserta.*')
            ->with([
                'suratMasuk:id,campus_id',
                'suratMasuk.campus:id,name',
                'studyProgram:id,name',
                'penilaianAkhir',
                'penempatan:id,peserta_id,period_number,start_date,end_date,status',
                'penempatan.lembarPemantauan' => fn ($lembar) => $lembar->select(['id', 'penempatan_id', 'status'])->withCount('entries'),
            ])
            ->search($params['search'] ?? null);

        if (! empty($filters['campus_id'])) {
            $query->whereHas('suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        $query->when($filters['study_program_id'] ?? null, fn (Builder $q, $value) => $q->where('magang_peserta.study_program_id', $value))
            ->when($filters['period_number'] ?? null, fn (Builder $q, $value) => $q->whereHas('penempatan', fn (Builder $p) => $p->valid()->where('magang_penempatan.period_number', (int) $value)))
            ->when($filters['date'] ?? null, fn (Builder $q, $value) => $q->where(fn (Builder $inner) => $inner
                ->where(fn (Builder $range) => $range->whereDate('magang_peserta.internship_start_date', '<=', $value)->whereDate('magang_peserta.internship_end_date', '>=', $value))
                ->orWhereHas('penempatan', fn (Builder $p) => $p->valid()->coveringDate($value))));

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
        $counts = ['total' => $this->baseQuery()->count()];

        foreach (self::STATUS_FILTERS as $status) {
            $counts[$status] = $this->applyStatusFilter($this->baseQuery(), $status)->count();
        }

        return $counts;
    }

    public function findDetailed(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()
            ->with([
                'suratMasuk.campus',
                'educationLevel',
                'studyProgram',
                'major',
                'tagihanAktif',
                'penempatan.ruangan',
                'penempatan.ci',
                'penempatan.lembarPemantauan.completer',
                'penempatan.lembarPemantauan.entries.nilai',
                'penempatan.lembarPemantauan.entries.ci',
                'penempatan.lembarPemantauan.entries.creator',
                'penilaianAkhir.predikat',
                'penilaianAkhir.creator',
                'penilaianAkhir.updater',
                'penilaianAkhir.finalizer',
                'penilaianAkhir.histories.actor',
            ])
            ->findOrFail($pesertaId);
    }

    public function lockPeserta(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()->lockForUpdate()->findOrFail($pesertaId);
    }

    public function lockPenilaian(string $pesertaId): ?MagangPenilaianAkhir
    {
        return MagangPenilaianAkhir::query()->where('peserta_id', $pesertaId)->lockForUpdate()->first();
    }

    public function studyProgramOptions(): Collection
    {
        return StudyProgram::query()
            ->select(['id', 'name'])
            ->whereIn('id', MagangPeserta::query()->whereHas('lembarPemantauan')->whereNotNull('study_program_id')->select('study_program_id'))
            ->orderBy('name')
            ->get();
    }

    /**
     * Peserta yang sudah memiliki data pemantauan, atau sudah memiliki penilaian akhir.
     */
    protected function baseQuery(): Builder
    {
        return MagangPeserta::query()
            ->where(fn (Builder $q) => $q->whereHas('lembarPemantauan')->orWhereHas('penilaianAkhir'));
    }

    protected function applyStatusFilter(Builder $query, string $status): Builder
    {
        $penilaian = fn (MagangPenilaianAkhirStatus $value) => fn (Builder $p) => $p->where('status', $value->value);

        return match ($status) {
            'completed' => $query->whereHas('penilaianAkhir', $penilaian(MagangPenilaianAkhirStatus::Completed)),
            'in_progress' => $query->whereHas('penilaianAkhir', $penilaian(MagangPenilaianAkhirStatus::InProgress)),
            'ready' => $query->whereDoesntHave('penilaianAkhir')
                ->whereHas('penempatan', fn (Builder $p) => $p->valid())
                ->whereDoesntHave('penempatan', fn (Builder $p) => $this->blockingPlacement($p)),
            'not_ready' => $query->whereDoesntHave('penilaianAkhir')
                ->where(fn (Builder $q) => $q
                    ->whereDoesntHave('penempatan', fn (Builder $p) => $p->valid())
                    ->orWhereHas('penempatan', fn (Builder $p) => $this->blockingPlacement($p))),
            default => $query,
        };
    }

    /**
     * Periode valid yang menghalangi kesiapan: lembar belum Selesai, atau (bila diwajibkan) periode belum berakhir.
     */
    protected function blockingPlacement(Builder $query): Builder
    {
        $requireEnded = (bool) config('diklat.magang.final_assessment.require_period_ended', true);
        $today = Carbon::today()->toDateString();

        return $query->valid()->where(function (Builder $p) use ($requireEnded, $today) {
            $p->whereDoesntHave('lembarPemantauan', fn (Builder $lembar) => $lembar->where('status', MagangPemantauanStatus::Completed->value));

            if ($requireEnded) {
                $p->orWhereDate('magang_penempatan.end_date', '>=', $today);
            }
        });
    }
}
