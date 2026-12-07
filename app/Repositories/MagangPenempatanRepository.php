<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangPenempatanRepositoryInterface;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Master\Campus;
use App\Models\Master\ClinicalInstructor;
use App\Models\Master\HospitalUnit;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MagangPenempatanRepository implements MagangPenempatanRepositoryInterface
{
    public const STATUS_FILTERS = ['unplaced', 'placed', 'scheduled', 'active', 'completed', 'no_next'];

    public function paginatePeserta(array $params = []): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];

        $query = $this->baseQuery()
            ->with($this->listRelations())
            ->search($params['search'] ?? null);

        if (! empty($filters['campus_id'])) {
            $query->whereHas('suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        $placementFilters = array_filter([
            'ruangan_id' => $filters['ruangan_id'] ?? null,
            'ci_id' => $filters['ci_id'] ?? null,
            'date' => $filters['date'] ?? null,
            'period_number' => $filters['period_number'] ?? null,
        ], fn ($value) => filled($value));

        if ($placementFilters !== []) {
            $query->whereHas('penempatan', function (Builder $penempatan) use ($placementFilters) {
                $penempatan->valid()
                    ->when($placementFilters['ruangan_id'] ?? null, fn (Builder $q, $value) => $q->where('ruangan_id', $value))
                    ->when($placementFilters['ci_id'] ?? null, fn (Builder $q, $value) => $q->where('ci_id', $value))
                    ->when($placementFilters['date'] ?? null, fn (Builder $q, $value) => $q->coveringDate($value))
                    ->when($placementFilters['period_number'] ?? null, fn (Builder $q, $value) => $q->where('period_number', (int) $value));
            });
        }

        if (! empty($params['status'])) {
            $this->applyStatusFilter($query, (string) $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'registration_number');
        $direction = strtolower((string) ($params['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $sort = in_array($sort, ['registration_number', 'full_name', 'internship_start_date'], true) ? $sort : 'registration_number';

        return $query->orderBy($sort, $direction)
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function summary(): array
    {
        $today = Carbon::today();

        return [
            'ready' => $this->readyQuery()->whereDoesntHave('penempatan', fn (Builder $q) => $q->valid())->count(),
            'placed' => MagangPeserta::query()->whereHas('penempatan', fn (Builder $q) => $q->valid())->count(),
            'active' => MagangPeserta::query()->whereHas('penempatan', fn (Builder $q) => $q->whereEffectiveStatus(MagangPenempatanStatus::Active, $today))->count(),
            'upcoming' => MagangPenempatan::query()->whereEffectiveStatus(MagangPenempatanStatus::Scheduled, $today)->count(),
            'no_next' => $this->applyStatusFilter(MagangPeserta::query(), 'no_next')->count(),
        ];
    }

    public function findPeserta(string $id): MagangPeserta
    {
        return MagangPeserta::query()
            ->with([
                'suratMasuk.campus',
                'educationLevel',
                'studyProgram',
                'tagihanAktif',
                'orientasiPeserta.orientasi',
                'penempatan.ruangan',
                'penempatan.ci.unit',
                'penempatan.creator',
                'penempatan.canceller',
                'penempatan.lembarPemantauan' => fn ($lembar) => $lembar->withCount('entries'),
                'penempatanHistories.actor',
                'penempatanHistories.penempatan',
            ])
            ->findOrFail($id);
    }

    public function lockPeserta(string $id): MagangPeserta
    {
        return MagangPeserta::query()->lockForUpdate()->findOrFail($id);
    }

    public function lockPesertaMany(array $ids): Collection
    {
        return MagangPeserta::query()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
    }

    public function lockPenempatan(string $id): MagangPenempatan
    {
        return MagangPenempatan::query()->lockForUpdate()->findOrFail($id);
    }

    public function pesertaForBulk(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return MagangPeserta::query()
            ->with([...$this->listRelations(), 'orientasiPeserta.orientasi'])
            ->whereIn('id', $ids)
            ->orderBy('full_name')
            ->get();
    }

    public function roomOptions(?string $includeId = null): Collection
    {
        return HospitalUnit::query()
            ->where(fn (Builder $query) => $query->where('is_active', true)
                ->when($includeId, fn (Builder $q) => $q->orWhere('id', $includeId)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);
    }

    public function instructorOptions(?string $includeId = null): Collection
    {
        return ClinicalInstructor::query()
            ->with('unit:id,name')
            ->where(fn (Builder $query) => $query->where('is_active', true)
                ->when($includeId, fn (Builder $q) => $q->orWhere('id', $includeId)))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function campusOptions(): Collection
    {
        return Campus::query()
            ->whereIn('id', MagangSuratMasuk::query()->select('campus_id'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function maxPeriodNumber(): int
    {
        return (int) MagangPenempatan::query()->valid()->max('period_number');
    }

    /**
     * @return array<int|string, mixed>
     */
    protected function listRelations(): array
    {
        return [
            'suratMasuk:id,letter_number,campus_id',
            'suratMasuk.campus:id,name',
            'educationLevel:id,name',
            'studyProgram:id,name',
            'tagihanAktif',
            'penempatan.ruangan:id,name,code,is_active,deleted_at',
            'penempatan.ci:id,name,position,hospital_unit_id,is_active,deleted_at',
        ];
    }

    /**
     * Peserta yang sudah selesai orientasi atau sudah pernah memiliki penempatan.
     */
    protected function baseQuery(): Builder
    {
        return MagangPeserta::query()->where(fn (Builder $query) => $query
            ->where('magang_peserta.orientation_status', MagangPesertaOrientasiStatus::Completed->value)
            ->orWhereHas('penempatan'));
    }

    protected function readyQuery(): Builder
    {
        return MagangPeserta::query()
            ->where('magang_peserta.status', MagangPesertaStatus::Verified->value)
            ->where('magang_peserta.orientation_status', MagangPesertaOrientasiStatus::Completed->value)
            ->whereHas('tagihan', fn (Builder $tagihan) => $tagihan->where('magang_tagihan.status', MagangTagihanStatus::Paid->value));
    }

    protected function applyStatusFilter(Builder $query, string $status): Builder
    {
        $today = Carbon::today();
        $valid = fn (Builder $q) => $q->valid();

        return match ($status) {
            'unplaced' => $query->whereDoesntHave('penempatan', $valid),
            'placed' => $query->whereHas('penempatan', $valid),
            'active' => $query->whereHas('penempatan', fn (Builder $q) => $q->whereEffectiveStatus(MagangPenempatanStatus::Active, $today)),
            'scheduled' => $query
                ->whereHas('penempatan', fn (Builder $q) => $q->whereEffectiveStatus(MagangPenempatanStatus::Scheduled, $today))
                ->whereDoesntHave('penempatan', fn (Builder $q) => $q->whereEffectiveStatus(MagangPenempatanStatus::Active, $today)),
            'completed' => $query
                ->whereHas('penempatan', $valid)
                ->whereDoesntHave('penempatan', fn (Builder $q) => $q->valid()->whereDate('end_date', '>=', $today->toDateString())),
            // Sudah memiliki penempatan, tidak ada periode mendatang, dan periode terakhir berakhir sebelum masa magang selesai.
            'no_next' => $query
                ->whereNotNull('magang_peserta.internship_end_date')
                ->whereHas('penempatan', $valid)
                ->whereDoesntHave('penempatan', fn (Builder $q) => $q->whereEffectiveStatus(MagangPenempatanStatus::Scheduled, $today))
                ->whereDoesntHave('penempatan', fn (Builder $q) => $q->valid()->whereColumn('magang_penempatan.end_date', '>=', 'magang_peserta.internship_end_date')),
            default => $query,
        };
    }
}
