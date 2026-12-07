<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface ActivityCompletionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateApplications(array $params = []): LengthAwarePaginator;

    public function findApplicationDetailed(string $applicationId): Model;

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection;
}
