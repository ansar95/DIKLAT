<?php

namespace App\Contracts\Repositories;

use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratSelesai;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MagangSuratSelesaiRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePeserta(array $params = []): LengthAwarePaginator;

    /**
     * @return array{total: int, waiting: int, issued: int, not_eligible: int}
     */
    public function summary(): array;

    public function findPesertaDetailed(string $pesertaId): MagangPeserta;

    public function findByUuid(string $uuid): ?MagangSuratSelesai;

    public function lockPeserta(string $pesertaId): MagangPeserta;

    public function lockActive(string $pesertaId): ?MagangSuratSelesai;

    public function lockByUuid(string $uuid): MagangSuratSelesai;

    public function campusOptions(): Collection;

    public function studyProgramOptions(): Collection;

    /**
     * @return list<int>
     */
    public function yearOptions(): array;
}
