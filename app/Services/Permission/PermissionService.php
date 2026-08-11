<?php

namespace App\Services\Permission;

use App\DTOs\Permission\PermissionData;
use App\Models\Permission;
use App\Repositories\PermissionRepository;
use App\Services\Concerns\MasterService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PermissionService extends MasterService
{
    public function __construct(
        PermissionRepository $repository,
    ) {
        parent::__construct($repository);
    }

    public function createFromDto(PermissionData $data): Permission
    {
        return DB::transaction(fn () => $this->repository->create($data->toArray()));
    }

    public function updateFromDto(string $id, PermissionData $data): Permission
    {
        return DB::transaction(fn () => $this->repository->update($id, $data->toArray()));
    }

    /**
     * @return array<string, Collection<int, Permission>>
     */
    public function groupedByModule(): array
    {
        $grouped = [];

        foreach ($this->repository->allGroupedByModule() as $permission) {
            /** @var Permission $permission */
            $module = $permission->module ?? 'general';
            $grouped[$module] ??= collect();
            $grouped[$module]->push($permission);
        }

        return $grouped;
    }
}
