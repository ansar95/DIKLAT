<?php

namespace App\Repositories;

use App\Contracts\Repositories\ApplicantRepositoryInterface;
use App\Models\Applicant;
use App\Repositories\Concerns\MasterRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ApplicantRepository extends MasterRepository implements ApplicantRepositoryInterface
{
    public function __construct(Applicant $model)
    {
        parent::__construct($model);
    }

    protected function searchableColumns(): array
    {
        return [
            'full_name',
            'nim',
            'email',
            'phone',
            'campus.name',
            'studyProgram.name',
            'major.name',
        ];
    }

    protected function sortableColumns(): array
    {
        return [
            'full_name',
            'email',
            'phone',
            'gender',
            'birth_date',
            'is_active',
            'created_at',
            'updated_at',
        ];
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        foreach (['campus_id', 'education_level_id', 'study_program_id', 'major_id', 'gender'] as $column) {
            if (! empty($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }
    }

    public function findDetailed(string $id): Applicant
    {
        return $this->query()
            ->with([
                'campus',
                'educationLevel',
                'studyProgram',
                'major',
                'activities.performer',
                'documents',
                'loginHistories',
                'applications.service',
                'applications.invoice',
            ])
            ->findOrFail($id);
    }

    public function exportQuery(array $params = []): Collection
    {
        $query = $this->query()->with([
            'campus',
            'educationLevel',
            'studyProgram',
            'major',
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
