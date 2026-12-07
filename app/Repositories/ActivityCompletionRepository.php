<?php

namespace App\Repositories;

use App\Contracts\Repositories\ActivityCompletionRepositoryInterface;
use App\Models\Application;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ActivityCompletionRepository implements ActivityCompletionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateApplications(array $params = []): LengthAwarePaginator
    {
        $query = $this->baseQuery($params['filters'] ?? [])
            ->with([
                'applicant',
                'service',
                'issuedLetter',
                'completionLetter',
                'activityCompletion',
            ]);

        if (! empty($params['search'])) {
            $query->search($params['search']);
        }

        if (! empty($params['status'])) {
            $query->where('applications.status', $params['status']);
        }

        $sort = (string) ($params['sort'] ?? 'updated_at');
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['registration_number', 'title', 'status', 'submitted_at', 'updated_at'];
        $query->orderBy('applications.'.(in_array($sort, $allowed, true) ? $sort : 'updated_at'), $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function findApplicationDetailed(string $applicationId): Application
    {
        return Application::query()
            ->with([
                'applicant.campus',
                'applicant.studyProgram',
                'applicant.major',
                'applicant.user',
                'service.postActivityRequirements' => fn ($query) => $query->orderBy('sort_order'),
                'hospitalUnits',
                'issuedLetter.signatory',
                'completionLetter.signatory',
                'activities.performer',
                'activityCompletion.hospitalUnits',
                'activityCompletion.documents.requirement',
                'activityCompletion.documents.verifier',
                'activityCompletion.documents.uploader',
                'activityCompletion.versions.submitter',
                'activityCompletion.verifier',
                'activityCompletion.submitter',
            ])
            ->findOrFail($applicationId);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->baseQuery($filters)
            ->select('applications.status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('applications.status')
            ->pluck('aggregate', 'status')
            ->map(fn ($value) => (int) $value);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function baseQuery(array $filters): Builder
    {
        $query = Application::query()
            ->whereIn('applications.status', array_map(
                fn (ApplicationStatus $status) => $status->value,
                ApplicationStatus::completionMenuStatuses(),
            ))
            ->whereHas('issuedLetter');

        if (! empty($filters['type'])) {
            $query->where('applications.type', $filters['type']);
        }

        if (! empty($filters['service_id'])) {
            $query->where('applications.service_id', $filters['service_id']);
        }

        if (! empty($filters['owned_by_user_id'])) {
            $query->whereHas('applicant', fn (Builder $builder) => $builder->where('user_id', $filters['owned_by_user_id']));
        }

        return $query;
    }
}
