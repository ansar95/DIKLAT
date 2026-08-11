<?php

namespace App\Repositories;

use App\Contracts\Repositories\PaymentVerificationRepositoryInterface;
use App\Models\PaymentSubmission;
use App\Support\Enums\PaymentSubmissionStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PaymentVerificationRepository implements PaymentVerificationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator
    {
        return $this->filteredQuery($params)
            ->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function forExport(array $params = []): Collection
    {
        return $this->filteredQuery($params)->limit(2000)->get();
    }

    public function findDetailed(string $submissionId): PaymentSubmission
    {
        return PaymentSubmission::query()
            ->with([
                'invoice.bankAccount',
                'invoice.tariff',
                'application.applicant.campus',
                'application.applicant.studyProgram',
                'application.service',
                'application.activities.performer',
                'applicant',
                'verifier',
                'versions',
            ])
            ->findOrFail($submissionId);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function filteredQuery(array $params = []): Builder
    {
        $query = PaymentSubmission::query()
            ->with([
                'invoice',
                'application.applicant',
                'application.service',
                'applicant',
            ]);

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->whereHas('invoice', fn (Builder $q) => $q->where('invoice_number', 'like', "%{$term}%"))
                    ->orWhereHas('application', function (Builder $q) use ($term): void {
                        $q->where('registration_number', 'like', "%{$term}%")
                            ->orWhere('title', 'like', "%{$term}%");
                    })
                    ->orWhereHas('applicant', fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%"));
            });
        }

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        } else {
            $query->whereIn('status', array_map(
                fn (PaymentSubmissionStatus $status) => $status->value,
                PaymentSubmissionStatus::verificationMenuStatuses(),
            ));
        }

        if (! empty($params['service_id'])) {
            $query->whereHas('application', fn (Builder $q) => $q->where('service_id', $params['service_id']));
        }

        if (! empty($params['type'])) {
            $query->whereHas('application', fn (Builder $q) => $q->where('type', $params['type']));
        }

        $sort = $params['sort'] ?? 'submitted_at';
        $direction = strtolower((string) ($params['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowed = [
            'submitted_at',
            'transfer_date',
            'transfer_amount',
            'created_at',
            'verified_at',
            'status',
        ];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'submitted_at', $direction);

        return $query;
    }
}
