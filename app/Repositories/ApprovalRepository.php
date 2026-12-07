<?php

namespace App\Repositories;

use App\Contracts\Repositories\ApprovalRepositoryInterface;
use App\Models\Application;
use App\Models\IssuedLetter;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ApprovalRepository implements ApprovalRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator
    {
        return $this->applicationQuery($params)
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function forExport(array $params = []): Collection
    {
        return $this->applicationQuery($params)->limit(2000)->get();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateLetters(array $params = []): LengthAwarePaginator
    {
        $query = IssuedLetter::query()
            ->with(['application.applicant', 'application.service', 'signatory', 'issuer']);

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('letter_number', 'like', "%{$term}%")
                    ->orWhereHas('application', function (Builder $q) use ($term): void {
                        $q->where('registration_number', 'like', "%{$term}%")
                            ->orWhere('title', 'like', "%{$term}%")
                            ->orWhereHas('applicant', fn (Builder $a) => $a->where('full_name', 'like', "%{$term}%"));
                    });
            });
        }

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        $letterType = $params['letter_type'] ?? ($params['filters']['letter_type'] ?? null);

        if (! empty($letterType)) {
            $query->where('letter_type', $letterType);
        }

        $ownedByUserId = $params['owned_by_user_id']
            ?? ($params['filters']['owned_by_user_id'] ?? null);

        if (! empty($ownedByUserId)) {
            $query->whereHas('application.applicant', function (Builder $builder) use ($ownedByUserId): void {
                $builder->where('user_id', $ownedByUserId);
            });
        }

        $sort = $params['sort'] ?? 'issued_at';
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['issued_at', 'letter_number', 'created_at', 'status'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'issued_at', $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function findApplicationDetailed(string $applicationId): Application
    {
        return Application::query()
            ->with([
                'applicant.campus',
                'applicant.studyProgram',
                'service.requirements',
                'documents.requirement',
                'hospitalUnits',
                'members',
                'invoice.bankAccount',
                'invoice.tariff',
                'paymentSubmission.versions',
                'paymentSubmission.verifier',
                'activities.performer',
                'approvals.decider',
                'issuedLetter.signatory',
                'issuedLetter.template',
            ])
            ->findOrFail($applicationId);
    }

    public function findLetterDetailed(string $letterId): IssuedLetter
    {
        return IssuedLetter::query()
            ->with([
                'application.applicant',
                'application.service',
                'signatory',
                'template',
                'issuer',
                'approval',
            ])
            ->findOrFail($letterId);
    }

    public function findLetterByVerificationUuid(string $uuid): ?IssuedLetter
    {
        return IssuedLetter::query()
            ->with(['application.applicant', 'application.service', 'signatory'])
            ->where('verification_uuid', $uuid)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applicationQuery(array $params = []): Builder
    {
        $query = Application::query()
            ->with([
                'applicant',
                'service',
                'paymentSubmission',
                'invoice',
                'issuedLetter',
                'latestApproval',
            ]);

        if (! empty($params['search'])) {
            $query->search($params['search']);
        }

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        } elseif (in_array($params['queue'] ?? null, ['approved', 'issued'], true)) {
            $query->whereIn('status', array_map(
                fn (ApplicationStatus $status) => $status->value,
                ApplicationStatus::permitIssuedStatuses(),
            ));
        } elseif (! empty($params['queue'])) {
            $query->where('status', match ($params['queue']) {
                'rejected' => ApplicationStatus::Rejected->value,
                default => ApplicationStatus::AwaitingApproval->value,
            });
        } else {
            $query->whereIn('status', array_map(
                fn (ApplicationStatus $status) => $status->value,
                ApplicationStatus::approvalMenuStatuses(),
            ));
        }

        if (! empty($params['type'])) {
            $query->where('type', $params['type']);
        }

        if (! empty($params['service_id'])) {
            $query->where('service_id', $params['service_id']);
        }

        if (! empty($params['decision'])) {
            $query->whereHas('latestApproval', fn (Builder $q) => $q->where('decision', $params['decision']));
        }

        $sort = $params['sort'] ?? 'submitted_at';
        $direction = strtolower((string) ($params['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowed = ['submitted_at', 'registration_number', 'title', 'status', 'created_at'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'submitted_at', $direction);

        return $query;
    }
}
