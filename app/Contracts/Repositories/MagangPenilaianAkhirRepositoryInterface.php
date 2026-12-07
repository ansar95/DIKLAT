<?php

namespace App\Contracts\Repositories;

use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPeserta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MagangPenilaianAkhirRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePeserta(array $params = []): LengthAwarePaginator;

    /**
     * @return array{total: int, not_ready: int, ready: int, in_progress: int, completed: int}
     */
    public function summary(): array;

    public function findDetailed(string $pesertaId): MagangPeserta;

    public function lockPeserta(string $pesertaId): MagangPeserta;

    public function lockPenilaian(string $pesertaId): ?MagangPenilaianAkhir;

    public function studyProgramOptions(): Collection;
}
