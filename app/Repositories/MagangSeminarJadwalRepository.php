<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangSeminarJadwalRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangSeminarJadwalStatus;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MagangSeminarJadwalRepository implements MagangSeminarJadwalRepositoryInterface
{
    public function paginate(array $params = []): LengthAwarePaginator
    {
        $query = $this->filteredQuery($params['filters'] ?? [])
            ->withCount(['keikutsertaanAktif as peserta_count'])
            ->search($params['search'] ?? null);

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'date');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, ['code', 'date', 'location', 'status', 'created_at'], true) ? $sort : 'date';

        $query->orderBy($sort, $direction);

        if ($sort === 'date') {
            $query->orderBy('start_time', $direction);
        }

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)), ['*'], $params['page_name'] ?? 'page');
    }

    public function statusCounts(array $filters = []): Collection
    {
        return $this->filteredQuery($filters)
            ->search($filters['search'] ?? null)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($value) => (int) $value);
    }

    public function paginateReady(array $params = []): LengthAwarePaginator
    {
        return $this->readyQuery()
            ->with($this->pesertaRelations())
            ->search($params['search'] ?? null)
            ->orderBy('full_name')
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)), ['*'], $params['page_name'] ?? 'page');
    }

    public function candidates(?string $search = null, bool $all = false, int $limit = 100): Collection
    {
        $query = $all
            ? MagangPeserta::query()->whereHas('seminarAktif', fn (Builder $p) => $p->where('option', MagangSeminarPengajuan::OPTION_YES))
            : $this->readyQuery();

        return $query
            ->with($this->pesertaRelations())
            ->search($search)
            ->orderBy('full_name')
            ->limit($limit)
            ->get();
    }

    public function activeOptions(?string $exceptId = null): Collection
    {
        return MagangSeminarJadwal::query()
            ->withCount(['keikutsertaanAktif as peserta_count'])
            ->whereIn('status', MagangSeminarJadwalStatus::activeValues())
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    public function findDetailed(string $id): MagangSeminarJadwal
    {
        return MagangSeminarJadwal::query()
            ->with([
                'creator',
                'updater',
                'completer',
                'canceller',
                'keikutsertaan' => fn ($query) => $query->orderBy('created_at'),
                'keikutsertaan.peserta.suratMasuk.campus',
                'keikutsertaan.peserta.studyProgram',
                'keikutsertaan.pengajuan',
                'keikutsertaan.recorder',
                'keikutsertaan.remover',
                'histories.actor',
                'histories.peserta',
            ])
            ->findOrFail($id);
    }

    public function lockForUpdate(string $id): MagangSeminarJadwal
    {
        return MagangSeminarJadwal::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function pesertaRelations(): array
    {
        return [
            'suratMasuk:id,letter_number,campus_id',
            'suratMasuk.campus:id,name',
            'studyProgram:id,name',
            'penilaianAkhir',
            'seminarAktif.keikutsertaan.jadwal',
        ];
    }

    protected function readyQuery(): Builder
    {
        return MagangPeserta::query()
            ->whereHas('penilaianAkhir', fn (Builder $p) => $p->where('status', MagangPenilaianAkhirStatus::Completed->value))
            ->whereHas('seminarAktif', fn (Builder $p) => $p
                ->where('option', MagangSeminarPengajuan::OPTION_YES)
                ->whereIn('status', [MagangSeminarStatus::Approved->value, MagangSeminarStatus::Absent->value]));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredQuery(array $filters): Builder
    {
        $query = MagangSeminarJadwal::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        return $query;
    }
}
