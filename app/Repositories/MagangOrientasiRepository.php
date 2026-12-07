<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangOrientasiRepositoryInterface;
use App\Models\Magang\MagangOrientasi;
use App\Models\Magang\MagangOrientasiPeserta;
use App\Models\Magang\MagangPeserta;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangOrientasiStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MagangOrientasiRepository implements MagangOrientasiRepositoryInterface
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
        $allowed = ['code', 'date', 'location', 'status', 'created_at'];
        $sort = in_array($sort, $allowed, true) ? $sort : 'date';

        $query->orderBy($sort, $direction);

        if ($sort === 'date') {
            $query->orderBy('start_time', $direction);
        }

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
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

    public function summary(): array
    {
        $today = Carbon::today()->toDateString();

        $participants = fn (array $statuses, ?string $date = null) => MagangOrientasiPeserta::query()
            ->whereNull('removed_at')
            ->whereHas('orientasi', fn (Builder $orientasi) => $orientasi
                ->whereIn('status', $statuses)
                ->when($date, fn (Builder $query) => $query->whereDate('date', $date)));

        $todayStatuses = [MagangOrientasiStatus::Scheduled->value, MagangOrientasiStatus::Completed->value];

        return [
            'today' => MagangOrientasi::query()
                ->whereDate('date', $today)
                ->where('status', '!=', MagangOrientasiStatus::Cancelled->value)
                ->count(),
            'upcoming' => MagangOrientasi::query()
                ->whereDate('date', '>', $today)
                ->whereIn('status', MagangOrientasiStatus::activeValues())
                ->count(),
            'scheduled_participants' => $participants([MagangOrientasiStatus::Scheduled->value])->count(),
            'present' => $participants($todayStatuses, $today)->where('attendance_status', MagangKehadiranStatus::Present->value)->count(),
            'not_present' => $participants($todayStatuses, $today)->where('attendance_status', '!=', MagangKehadiranStatus::Present->value)->count(),
            'ready' => $this->readyQuery()->count(),
        ];
    }

    public function calendar(Carbon $from, Carbon $to): Collection
    {
        return MagangOrientasi::query()
            ->withCount(['keikutsertaanAktif as peserta_count'])
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    public function paginateReadyPeserta(array $params = []): LengthAwarePaginator
    {
        $query = $this->readyQuery()
            ->with($this->pesertaRelations())
            ->search($params['search'] ?? null)
            ->orderBy('orientation_status')
            ->orderBy('verified_at');

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)), ['*'], $params['page_name'] ?? 'page');
    }

    public function candidates(?string $search = null, bool $all = false, int $limit = 100): Collection
    {
        $query = $all
            ? MagangPeserta::query()->where('magang_peserta.status', MagangPesertaStatus::Verified->value)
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
        return MagangOrientasi::query()
            ->withCount(['keikutsertaanAktif as peserta_count'])
            ->whereIn('status', MagangOrientasiStatus::activeValues())
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    public function findDetailed(string $id): MagangOrientasi
    {
        return MagangOrientasi::query()
            ->with([
                'creator',
                'updater',
                'completer',
                'canceller',
                'keikutsertaan' => fn ($query) => $query->orderBy('created_at'),
                'keikutsertaan.peserta.suratMasuk.campus',
                'keikutsertaan.peserta.studyProgram',
                'keikutsertaan.peserta.educationLevel',
                'keikutsertaan.peserta.tagihanAktif',
                'keikutsertaan.recorder',
                'keikutsertaan.remover',
                'histories.actor',
                'histories.peserta',
            ])
            ->findOrFail($id);
    }

    public function lockForUpdate(string $id): MagangOrientasi
    {
        return MagangOrientasi::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function pesertaRelations(): array
    {
        return [
            'suratMasuk:id,letter_number,campus_id',
            'suratMasuk.campus:id,name',
            'educationLevel:id,name',
            'studyProgram:id,name',
            'tagihanAktif',
        ];
    }

    protected function readyQuery(): Builder
    {
        return MagangPeserta::query()
            ->where('magang_peserta.status', MagangPesertaStatus::Verified->value)
            ->whereIn('magang_peserta.orientation_status', MagangPesertaOrientasiStatus::schedulableValues())
            ->whereHas('tagihan', fn (Builder $tagihan) => $tagihan->where('magang_tagihan.status', MagangTagihanStatus::Paid->value));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredQuery(array $filters): Builder
    {
        $query = MagangOrientasi::query();

        if (! empty($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        return $query;
    }
}
