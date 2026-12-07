<?php

namespace App\Repositories;

use App\Contracts\Repositories\MagangPesertaRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MagangPesertaRepository implements MagangPesertaRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginate(array $params = []): LengthAwarePaginator
    {
        $query = $this->baseQuery($params['filters'] ?? [])
            ->with([
                'suratMasuk:id,letter_number,campus_id,received_date',
                'suratMasuk.campus:id,name',
                'educationLevel:id,name',
                'studyProgram:id,name',
                'dokumenAktif:id,peserta_id,service_requirement_id,status',
            ])
            ->search($params['search'] ?? null);

        if (! empty($params['status'])) {
            $query->where('magang_peserta.status', $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'registration_number');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['registration_number', 'full_name', 'nim', 'status', 'created_at', 'submitted_at'];

        $query->orderBy('magang_peserta.'.(in_array($sort, $allowed, true) ? $sort : 'registration_number'), $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function findDetailed(string $id): MagangPeserta
    {
        return MagangPeserta::query()
            ->with([
                'suratMasuk.campus',
                'educationLevel',
                'studyProgram',
                'major',
                'creator',
                'verifier',
                'dokumen.persyaratan',
                'dokumen.uploader',
                'dokumen.verifier',
                'histories.actor',
                'tagihanAktif',
                'orientasiPeserta.orientasi',
                'penempatan.ruangan',
                'penempatan.ci',
                'penempatan.lembarPemantauan',
                'penilaianAkhir',
                'seminarAktif.keikutsertaan.jadwal',
                'seminarAktif.chooser',
            ])
            ->findOrFail($id);
    }

    public function lockForUpdate(string $id): MagangPeserta
    {
        return MagangPeserta::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->baseQuery($filters)
            ->search($filters['search'] ?? null)
            ->select('magang_peserta.status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('magang_peserta.status')
            ->pluck('aggregate', 'status')
            ->map(fn ($value) => (int) $value);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function baseQuery(array $filters): Builder
    {
        $query = MagangPeserta::query();

        if (! empty($filters['campus_id'])) {
            $query->whereHas('suratMasuk', fn (Builder $surat) => $surat->where('campus_id', $filters['campus_id']));
        }

        if (! empty($filters['education_level_id'])) {
            $query->where('magang_peserta.education_level_id', $filters['education_level_id']);
        }

        if (! empty($filters['surat_masuk_id'])) {
            $query->where('magang_peserta.surat_masuk_id', $filters['surat_masuk_id']);
        }

        if (! empty($filters['statuses'])) {
            $query->whereIn('magang_peserta.status', (array) $filters['statuses']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('magang_peserta.submitted_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('magang_peserta.submitted_at', '<=', $filters['date_to']);
        }

        return $query;
    }
}
