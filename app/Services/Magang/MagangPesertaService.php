<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangPesertaRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use App\Services\Concerns\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MagangPesertaService extends BaseService
{
    public function __construct(
        protected MagangPesertaRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginate($params);
    }

    public function find(string $id): MagangPeserta
    {
        return $this->repository->findDetailed($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->repository->statusCounts($filters);
    }
}
