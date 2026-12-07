<?php

namespace App\Contracts\Repositories;

use App\Models\Magang\MagangLembarPemantauan;
use App\Models\Magang\MagangPenempatan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MagangPemantauanRepositoryInterface
{
    /**
     * Daftar periode penempatan beserta lembar pemantauannya. $scopeUser diisi untuk membatasi ke CI milik pengguna.
     *
     * @param  array{search?: ?string, status?: ?string, sort?: ?string, direction?: ?string, per_page?: int, filters?: array<string, mixed>}  $params
     */
    public function paginatePlacements(array $params = [], ?User $scopeUser = null): LengthAwarePaginator;

    /**
     * @return array{total: int, not_assessed: int, in_progress: int, completed: int, follow_up: int}
     */
    public function summary(?User $scopeUser = null): array;

    public function findPlacement(string $penempatanId): MagangPenempatan;

    public function lockPenempatan(string $penempatanId): MagangPenempatan;

    public function lockLembarForPenempatan(string $penempatanId): ?MagangLembarPemantauan;

    /**
     * Aspek aktif terurut untuk snapshot lembar baru.
     */
    public function activeAspects(): Collection;

    /**
     * Peserta yang memiliki periode penempatan (dibatasi CI bila $scopeUser diisi), untuk pencatatan berdasarkan tanggal.
     */
    public function searchPeserta(?string $term, ?User $scopeUser = null, int $limit = 8): Collection;
}
