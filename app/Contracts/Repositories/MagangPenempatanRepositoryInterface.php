<?php

namespace App\Contracts\Repositories;

use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MagangPenempatanRepositoryInterface
{
    /**
     * Peserta siap ditempatkan dan peserta yang sudah memiliki penempatan.
     *
     * @param  array<string, mixed>  $params
     */
    public function paginatePeserta(array $params = []): LengthAwarePaginator;

    /**
     * @return array{ready: int, placed: int, active: int, upcoming: int, no_next: int}
     */
    public function summary(): array;

    public function findPeserta(string $id): MagangPeserta;

    public function lockPeserta(string $id): MagangPeserta;

    /**
     * @param  list<string>  $ids
     * @return Collection<string, MagangPeserta>
     */
    public function lockPesertaMany(array $ids): Collection;

    public function lockPenempatan(string $id): MagangPenempatan;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, MagangPeserta>
     */
    public function pesertaForBulk(array $ids): Collection;

    public function roomOptions(?string $includeId = null): Collection;

    public function instructorOptions(?string $includeId = null): Collection;

    public function campusOptions(): Collection;

    public function maxPeriodNumber(): int;
}
