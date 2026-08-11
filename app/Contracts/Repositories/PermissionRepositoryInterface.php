<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface PermissionRepositoryInterface extends RepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator;

    /**
     * @return Collection<int, Model>
     */
    public function allGroupedByModule(): Collection;

    /**
     * @return Collection<int, Model>
     */
    public function forModule(string $module): Collection;
}
