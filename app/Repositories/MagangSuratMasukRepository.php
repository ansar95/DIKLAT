<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangSuratMasukRepositoryInterface;
use App\Models\Magang\MagangSuratMasuk;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MagangSuratMasukRepository implements MagangSuratMasukRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginate(array $params = []): LengthAwarePaginator
    {
        $filters = $params['filters'] ?? [];

        $query = MagangSuratMasuk::query()
            ->with(['campus:id,name', 'peserta:id,surat_masuk_id,status'])
            ->withCount('peserta')
            ->search($params['search'] ?? null);

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        $this->applyFilters($query, $filters);

        $sort = (string) ($params['sort'] ?? 'received_date');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['letter_number', 'letter_date', 'received_date', 'subject', 'status', 'created_at', 'peserta_count'];

        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'received_date', $direction)
            ->orderByDesc('created_at');

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function findDetailed(string $id): MagangSuratMasuk
    {
        return MagangSuratMasuk::query()
            ->with([
                'campus',
                'creator',
                'updater',
                'peserta' => fn ($query) => $query->orderBy('registration_number'),
                'peserta.educationLevel',
                'peserta.studyProgram',
                'peserta.major',
                'peserta.dokumenAktif.persyaratan',
            ])
            ->findOrFail($id);
    }

    public function lockForUpdate(string $id): MagangSuratMasuk
    {
        return MagangSuratMasuk::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['campus_id'])) {
            $query->where('campus_id', $filters['campus_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('received_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('received_date', '<=', $filters['date_to']);
        }
    }
}
