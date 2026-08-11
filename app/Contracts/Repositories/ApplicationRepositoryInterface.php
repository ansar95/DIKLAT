<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface ApplicationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator;

    public function findOrFail(string $id): Model;

    public function findDetailed(string $id): Model;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Model;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): Model;

    public function delete(string $id): bool;

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Model>
     */
    public function exportQuery(array $params = []): Collection;
}
