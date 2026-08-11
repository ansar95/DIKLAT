<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface TariffDeterminationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator;

    public function findDetailed(string $id): Model;

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Model>
     */
    public function exportQuery(array $params = []): Collection;
}
