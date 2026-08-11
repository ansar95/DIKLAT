<?php

namespace App\Services\Concerns;

use App\Repositories\Concerns\MasterRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class MasterService extends BaseService
{
    public function __construct(
        protected MasterRepository $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateFiltered($params);
    }

    public function find(string $id): Model
    {
        return $this->repository->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Model
    {
        return DB::transaction(fn () => $this->repository->create($this->prepare($data)));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): Model
    {
        return DB::transaction(fn () => $this->repository->update($id, $this->prepare($data, $id)));
    }

    public function delete(string $id): bool
    {
        return DB::transaction(fn () => $this->repository->delete($id));
    }

    public function toggleActive(string $id): Model
    {
        return DB::transaction(fn () => $this->repository->toggleActive($id));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, ?string $id = null): array
    {
        return $data;
    }
}
