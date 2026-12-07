<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface MagangTagihanRepositoryInterface
{
    /**
     * Peserta lolos verifikasi beserta tagihan aktifnya (untuk penetapan tarif).
     *
     * @param  array<string, mixed>  $params
     */
    public function paginateTariffCandidates(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{pending: int, determined: int}
     */
    public function tariffCounts(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePayments(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function paymentCounts(array $filters = []): Collection;

    public function findDetailed(string $id): Model;

    public function lockForUpdate(string $id): Model;
}
