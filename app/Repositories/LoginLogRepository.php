<?php

namespace App\Repositories;

use App\Contracts\Repositories\LoginLogRepositoryInterface;
use App\Models\LoginLog;
use App\Repositories\Concerns\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LoginLogRepository extends BaseRepository implements LoginLogRepositoryInterface
{
    public function __construct(LoginLog $model)
    {
        parent::__construct($model);
    }

    public function paginateFiltered(array $params = []): LengthAwarePaginator
    {
        $query = $this->query();

        if (! empty($params['with'])) {
            $query->with($params['with']);
        }

        $this->applyFilters($query, $params['filters'] ?? []);
        $this->applySearch($query, $params['search'] ?? null);
        $this->applySort(
            $query,
            $params['sort'] ?? 'logged_in_at',
            $params['direction'] ?? 'desc',
        );

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function exportQuery(array $params = []): Collection
    {
        $query = $this->query()->with(['user']);

        $this->applyFilters($query, $params['filters'] ?? []);
        $this->applySearch($query, $params['search'] ?? null);
        $this->applySort(
            $query,
            $params['sort'] ?? 'logged_in_at',
            $params['direction'] ?? 'desc',
        );

        return $query->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('logged_in_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('logged_in_at', '<=', $filters['date_to']);
        }
    }

    protected function applySearch(Builder $query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $query->where(function (Builder $builder) use ($search): void {
            foreach (['name', 'username', 'email', 'ip_address', 'browser', 'platform'] as $index => $column) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $builder->{$method}($column, 'like', "%{$search}%");
            }
        });
    }

    protected function applySort(Builder $query, string $sort, string $direction): void
    {
        $allowed = [
            'logged_in_at',
            'logged_out_at',
            'name',
            'username',
            'email',
            'status',
            'created_at',
        ];

        if (! in_array($sort, $allowed, true)) {
            $sort = 'logged_in_at';
        }

        $query->orderBy($sort, strtolower($direction) === 'asc' ? 'asc' : 'desc');
    }
}
