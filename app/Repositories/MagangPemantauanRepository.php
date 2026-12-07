<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangPemantauanRepositoryInterface;
use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\MonitoringAspect;
use App\Models\User;
use App\Support\Enums\MagangPemantauanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class MagangPemantauanRepository implements MagangPemantauanRepositoryInterface
{
    public const STATUS_FILTERS = ['not_assessed', 'in_progress', 'completed', 'follow_up'];

    public function paginatePlacements(array $params = [], ?User $scopeUser = null): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];

        $query = $this->baseQuery($scopeUser)
            ->with([
                'peserta:id,registration_number,full_name,nim,surat_masuk_id',
                'peserta.suratMasuk:id,campus_id',
                'peserta.suratMasuk.campus:id,name',
                'ruangan:id,name,code,is_active,deleted_at',
                'ci:id,name,position,user_id,is_active,deleted_at',
                'lembarPemantauan' => fn ($lembar) => $lembar->withCount([
                    'entries',
                    'entries as follow_up_count' => fn (Builder $entry) => $entry->where('needs_follow_up', true),
                ]),
            ]);

        if (filled($params['search'] ?? null)) {
            $query->whereHas('peserta', fn (Builder $peserta) => $peserta->search($params['search']));
        }

        if (! empty($filters['campus_id'])) {
            $query->whereHas('peserta.suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        $query->when($filters['ruangan_id'] ?? null, fn (Builder $q, $value) => $q->where('magang_penempatan.ruangan_id', $value))
            ->when($filters['ci_id'] ?? null, fn (Builder $q, $value) => $q->where('magang_penempatan.ci_id', $value))
            ->when($filters['period_number'] ?? null, fn (Builder $q, $value) => $q->where('magang_penempatan.period_number', (int) $value))
            ->when($filters['date'] ?? null, fn (Builder $q, $value) => $q->coveringDate($value));

        if (! empty($params['status'])) {
            $this->applyStatusFilter($query, (string) $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'start_date');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, ['start_date', 'end_date', 'period_number'], true) ? $sort : 'start_date';

        return $query->orderBy("magang_penempatan.{$sort}", $direction)
            ->orderBy('magang_penempatan.created_at')
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function summary(?User $scopeUser = null): array
    {
        return [
            'total' => $this->baseQuery($scopeUser)->count(),
            'not_assessed' => $this->applyStatusFilter($this->baseQuery($scopeUser), 'not_assessed')->count(),
            'in_progress' => $this->applyStatusFilter($this->baseQuery($scopeUser), 'in_progress')->count(),
            'completed' => $this->applyStatusFilter($this->baseQuery($scopeUser), 'completed')->count(),
            'follow_up' => $this->applyStatusFilter($this->baseQuery($scopeUser), 'follow_up')->count(),
        ];
    }

    public function findPlacement(string $penempatanId): MagangPenempatan
    {
        return MagangPenempatan::query()
            ->with([
                'peserta.suratMasuk.campus',
                'peserta.educationLevel',
                'peserta.studyProgram',
                'peserta.major',
                'ruangan',
                'ci.unit',
                'lembarPemantauan.creator',
                'lembarPemantauan.completer',
                'lembarPemantauan.entries.nilai',
                'lembarPemantauan.entries.ci',
                'lembarPemantauan.entries.creator',
                'lembarPemantauan.entries.updater',
                'lembarPemantauan.histories.actor',
                'lembarPemantauan.histories.entry',
            ])
            ->findOrFail($penempatanId);
    }

    public function lockPenempatan(string $penempatanId): MagangPenempatan
    {
        return MagangPenempatan::query()->with('ci')->lockForUpdate()->findOrFail($penempatanId);
    }

    public function lockLembarForPenempatan(string $penempatanId): ?MagangLembarPemantauan
    {
        return MagangLembarPemantauan::query()->where('penempatan_id', $penempatanId)->lockForUpdate()->first();
    }

    public function activeAspects(): Collection
    {
        return MonitoringAspect::query()->active()->ordered()->get();
    }

    public function searchPeserta(?string $term, ?User $scopeUser = null, int $limit = 8): Collection
    {
        $placementScope = fn (Builder $penempatan) => $this->applyScope($penempatan->valid(), $scopeUser);

        return MagangPeserta::query()
            ->select(['id', 'registration_number', 'full_name', 'nim'])
            ->whereHas('penempatan', $placementScope)
            ->with(['penempatan' => fn ($penempatan) => $this->applyScope($penempatan->valid(), $scopeUser)
                ->with(['ruangan:id,name,deleted_at', 'ci:id,name,deleted_at'])])
            ->search($term)
            ->orderBy('full_name')
            ->limit($limit)
            ->get();
    }

    /**
     * Periode valid, ditambah periode dibatalkan yang sudah memiliki lembar agar histori tetap dapat dibuka.
     */
    protected function baseQuery(?User $scopeUser): Builder
    {
        $query = MagangPenempatan::query()
            ->where(fn (Builder $q) => $q->valid()->orWhereHas('lembarPemantauan'));

        return $this->applyScope($query, $scopeUser);
    }

    /**
     * Pengguna tanpa izin lihat semua hanya melihat periode yang CI-nya terhubung ke akunnya.
     */
    protected function applyScope(Builder|Relation $query, ?User $scopeUser): Builder|Relation
    {
        if ($scopeUser === null) {
            return $query;
        }

        return $query->whereHas('ci', fn (Builder $ci) => $ci->forUser($scopeUser->getKey()));
    }

    protected function applyStatusFilter(Builder $query, string $status): Builder
    {
        return match ($status) {
            'not_assessed' => $query->where(fn (Builder $q) => $q
                ->whereDoesntHave('lembarPemantauan')
                ->orWhereHas('lembarPemantauan', fn (Builder $lembar) => $lembar->where('status', MagangPemantauanStatus::NotAssessed->value))),
            'in_progress' => $query->whereHas('lembarPemantauan', fn (Builder $lembar) => $lembar->where('status', MagangPemantauanStatus::InProgress->value)),
            'completed' => $query->whereHas('lembarPemantauan', fn (Builder $lembar) => $lembar->where('status', MagangPemantauanStatus::Completed->value)),
            'follow_up' => $query->whereHas('lembarPemantauan.entries', fn (Builder $entry) => $entry->where('needs_follow_up', true)),
            default => $query,
        };
    }
}
