<?php

namespace App\Repositories;

use App\Contracts\Repositories\PermissionRepositoryInterface;
use App\Models\Permission;
use App\Repositories\Concerns\MasterRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PermissionRepository extends MasterRepository implements PermissionRepositoryInterface
{
    public function __construct(Permission $model)
    {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return [
            'name',
            'module',
            'label',
            'description',
        ];
    }

    protected function sortableColumns(): array
    {
        return [
            'name',
            'module',
            'label',
            'sort_order',
            'created_at',
            'updated_at',
        ];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['module'])) {
            $query->where('module', $filters['module']);
        }
    }

    public function allGroupedByModule(): Collection
    {
        return $this->query()
            ->orderBy('module')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function forModule(string $module): Collection
    {
        return $this->query()
            ->forModule($module)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
