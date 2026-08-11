<?php

namespace App\Repositories;

use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Support\Enums\InvoiceStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PaymentRepository implements PaymentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateAwaiting(array $params = []): LengthAwarePaginator
    {
        $query = Invoice::query()
            ->with(['application.applicant', 'application.service', 'bankAccount', 'paymentSubmission'])
            ->whereIn('status', [
                InvoiceStatus::Unpaid->value,
                InvoiceStatus::AwaitingPaymentVerification->value,
            ]);

        $this->applyInvoiceSearch($query, $params['search'] ?? null);

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        if (! empty($params['applicant_id'])) {
            $query->whereHas('application', fn (Builder $q) => $q->where('applicant_id', $params['applicant_id']));
        }

        $sort = $params['sort'] ?? 'due_at';
        $direction = strtolower((string) ($params['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowed = ['due_at', 'issued_at', 'total_amount', 'invoice_number', 'created_at'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'due_at', $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateHistory(array $params = []): LengthAwarePaginator
    {
        $query = PaymentSubmission::query()
            ->with(['invoice.application.service', 'invoice.bankAccount', 'applicant', 'application']);

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->whereHas('invoice', fn (Builder $q) => $q->where('invoice_number', 'like', "%{$term}%"))
                    ->orWhereHas('application', fn (Builder $q) => $q->where('registration_number', 'like', "%{$term}%"))
                    ->orWhereHas('applicant', fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%"));
            });
        }

        if (! empty($params['applicant_id'])) {
            $query->where('applicant_id', $params['applicant_id']);
        }

        if (! empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        $sort = $params['sort'] ?? 'submitted_at';
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['submitted_at', 'transfer_date', 'transfer_amount', 'created_at'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'submitted_at', $direction);

        return $query->paginate((int) ($params['per_page'] ?? config('diklat.pagination.default', 15)));
    }

    public function findInvoiceDetailed(string $invoiceId): Invoice
    {
        return Invoice::query()
            ->with([
                'application.applicant.campus',
                'application.applicant.studyProgram',
                'application.service',
                'application.activities.performer',
                'bankAccount',
                'tariff',
                'paymentSubmission.versions',
                'paymentSubmission.verifier',
            ])
            ->findOrFail($invoiceId);
    }

    public function findSubmissionDetailed(string $submissionId): PaymentSubmission
    {
        return PaymentSubmission::query()
            ->with([
                'invoice.bankAccount',
                'invoice.tariff',
                'application.service',
                'application.activities.performer',
                'applicant',
                'versions',
                'verifier',
            ])
            ->findOrFail($submissionId);
    }

    protected function applyInvoiceSearch(Builder $query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $query->where(function (Builder $builder) use ($search): void {
            $builder->where('invoice_number', 'like', "%{$search}%")
                ->orWhereHas('application', function (Builder $q) use ($search): void {
                    $q->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('applicant', fn (Builder $a) => $a->where('full_name', 'like', "%{$search}%"));
                });
        });
    }
}
