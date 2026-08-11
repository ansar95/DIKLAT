<?php

namespace App\Repositories;

use App\Contracts\Repositories\ApplicationRepositoryInterface;
use App\Models\Application;
use App\Repositories\Concerns\MasterRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ApplicationRepository extends MasterRepository implements ApplicationRepositoryInterface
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
            'start_date',
            'end_date',
            'submitted_at',
            'sla_due_at',
            'created_at',
            'updated_at',
        ];
    }

    protected function applyStatusFilter(Builder $query, ?string $status): void
    {
        if (blank($status)) {
            return;
        }

        $query->where('status', $status);
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (! empty($filters['applicant_id'])) {
            $query->where('applicant_id', $filters['applicant_id']);
        }

        if (! empty($filters['owned_by_user_id'])) {
            $query->whereHas('applicant', function (Builder $builder) use ($filters): void {
                $builder->where('user_id', $filters['owned_by_user_id']);
            });
        }

        if (! empty($filters['hospital_unit_id'])) {
            $query->whereHas('hospitalUnits', function (Builder $builder) use ($filters): void {
                $builder->where('hospital_units.id', $filters['hospital_unit_id']);
            });
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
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
                'members.studyProgram',
                'members.major',
                'documents.requirement',
                'activities.performer',
                'creator',
                'issuedLetter.signatory',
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
            $params['sort'] ?? 'created_at',
            $params['direction'] ?? 'desc',
        );

        return $query->get();
    }
}
