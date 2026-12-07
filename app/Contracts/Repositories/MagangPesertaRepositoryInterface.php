<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface MagangPesertaRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginate(array $params = []): LengthAwarePaginator;

    public function findDetailed(string $id): Model;

    public function lockForUpdate(string $id): Model;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection;
}
