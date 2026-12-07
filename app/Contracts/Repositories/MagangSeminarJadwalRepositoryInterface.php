<?php

namespace App\Contracts\Repositories;

use App\Models\Magang\MagangSeminarJadwal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MagangSeminarJadwalRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginate(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection;

    /**
     * Peserta dengan pengajuan disetujui (atau tidak hadir) yang belum memiliki jadwal aktif.
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateReady(array $params = []): LengthAwarePaginator;

    public function candidates(?string $search = null, bool $all = false, int $limit = 100): Collection;

    public function activeOptions(?string $exceptId = null): Collection;

    public function findDetailed(string $id): MagangSeminarJadwal;

    public function lockForUpdate(string $id): MagangSeminarJadwal;
}
