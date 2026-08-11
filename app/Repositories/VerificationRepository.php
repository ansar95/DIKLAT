<?php

namespace App\Repositories;

use App\Contracts\Repositories\VerificationRepositoryInterface;
use App\Models\Application;
use App\Repositories\Concerns\MasterRepository;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class VerificationRepository extends MasterRepository implements VerificationRepositoryInterface
{
    public function __construct(Application $model)
    {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return [
            'registration_number',
            'title',
            'applicant.full_name',
            'service.name',
        ];
    }

    protected function sortableColumns(): array
    {
        return [
            'registration_number',
            'title',
            'type',
            'status',
            'submitted_at',
            'sla_due_at',
            'created_at',
            'updated_at',
        ];
    }

    protected function applyStatusFilter(Builder $query, ?string $status): void
    {
        if (blank($status)) {
            $query->whereIn('status', array_map(
                fn (ApplicationStatus $item) => $item->value,
                ApplicationStatus::verificationMenuStatuses(),
            ));

            return;
        }

        $query->where('status', $status);
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        $query->whereNotNull('submitted_at')
            ->where('status', '!=', ApplicationStatus::Draft->value);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }
    }

    public function findDetailed(string $id): Application
    {
        return $this->query()
            ->with([
                'applicant.campus',
                'applicant.studyProgram',
                'applicant.major',
                'service.requirements' => fn ($q) => $q->active()->orderBy('sort_order'),
                'hospitalUnits',
                'documents.requirement',
                'documents.verifier',
                'activities.performer',
                'verifier',
            ])
            ->findOrFail($id);
    }

    public function exportQuery(array $params = []): Collection
    {
        $query = $this->query()->with([
            'applicant',
            'service',
            'hospitalUnits',
        ]);

        $this->applySearch($query, $params['search'] ?? null);
        $this->applyStatusFilter($query, $params['status'] ?? null);
        $this->applyCustomFilters($query, $params['filters'] ?? []);
        $this->applySort(
            $query,
            $params['sort'] ?? 'submitted_at',
            $params['direction'] ?? 'asc',
        );

        return $query->get();
    }
}
