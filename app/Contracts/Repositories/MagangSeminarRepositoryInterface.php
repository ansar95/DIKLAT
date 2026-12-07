<?php

namespace App\Contracts\Repositories;

use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MagangSeminarRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePeserta(array $params = []): LengthAwarePaginator;

    /**
     * @return array<string, int>
     */
    public function summary(): array;

    public function findPengajuanDetailed(string $id): MagangSeminarPengajuan;

    public function findPesertaDetailed(string $pesertaId): MagangPeserta;

    public function lockPeserta(string $pesertaId): MagangPeserta;

    public function lockCurrentPengajuan(string $pesertaId): ?MagangSeminarPengajuan;

    public function lockPengajuan(string $id): MagangSeminarPengajuan;

    public function studyProgramOptions(): Collection;

    public function pesertaHistories(string $pesertaId): Collection;
}
