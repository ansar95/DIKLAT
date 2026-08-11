<?php

namespace App\Repositories\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

abstract class MasterRepository extends BaseRepository
{
    /**
     * @return list<string>
     */
    abstract protected function searchableColumns(): array;

    /**
     * @param  array{
     *     search?: string|null,
     *     status?: string|null,
     *     sort?: string|null,
     *     direction?: string|null,
     *     filters?: array<string, mixed>,
     *     with?: list<string>,
     *     per_page?: int
     * }  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator
    {
        $query = $this->query();

        if (! empty($params['with'])) {
            $query->with($params['with']);
        }

        $this->applySearch($query, $params['search'] ?? null);
        $this->applyStatusFilter($query, $params['status'] ?? null);
        $this->applyCustomFilters($query, $params['filters'] ?? []);
        $this->applySort(
            $query,
            $params['sort'] ?? 'created_at',
            $params['direction'] ?? 'desc',
        );

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    protected function applySearch(Builder $query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $columns = $this->searchableColumns();

        $query->where(function (Builder $builder) use ($columns, $search): void {
            foreach ($columns as $index => $column) {
                if (str_contains($column, '.')) {
                    [$relation, $relationColumn] = explode('.', $column, 2);
                    $method = $index === 0 ? 'whereHas' : 'orWhereHas';
                    $builder->{$method}($relation, function (Builder $relationQuery) use ($relationColumn, $search): void {
                        $relationQuery->where($relationColumn, 'like', "%{$search}%");
                    });

                    continue;
                }

                $method = $index === 0 ? 'where' : 'orWhere';
                $builder->{$method}($column, 'like', "%{$search}%");
            }
        });
    }

    protected function applyStatusFilter(Builder $query, ?string $status): void
    {
        if ($status === 'active') {
            $query->where('is_active', true);
        }

        if ($status === 'inactive') {
            $query->where('is_active', false);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        foreach ($filters as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where($column, $value);
        }
    }

    protected function applySort(Builder $query, string $sort, string $direction): void
    {
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';
        $allowed = $this->sortableColumns();

        if (! in_array($sort, $allowed, true)) {
            $sort = 'created_at';
        }

        $query->orderBy($sort, $direction);
    }

    /**
     * @return list<string>
     */
    protected function sortableColumns(): array
    {
        return array_values(array_unique(array_merge(
            $this->searchableColumns(),
            ['created_at', 'updated_at', 'sort_order', 'is_active', 'name'],
        )));
    }

    public function toggleActive(string $id): mixed
    {
        $record = $this->findOrFail($id);
        $record->update(['is_active' => ! $record->is_active]);

        return $record->refresh();
    }
}
