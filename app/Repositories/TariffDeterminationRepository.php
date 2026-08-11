<?php

namespace App\Repositories;

use App\Contracts\Repositories\TariffDeterminationRepositoryInterface;
use App\Models\Application;
use App\Repositories\Concerns\MasterRepository;
use App\Support\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TariffDeterminationRepository extends MasterRepository implements TariffDeterminationRepositoryInterface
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
            'invoice.invoice_number',
        ];
    }

    protected function sortableColumns(): array
    {
        return [
            'registration_number',
            'title',
            'type',
            'status',
            'verification_completed_at',
            'submitted_at',
            'created_at',
            'updated_at',
        ];
    }

    protected function applyStatusFilter(Builder $query, ?string $status): void
    {
        if (blank($status)) {
            $query->whereIn('status', array_map(
                fn (ApplicationStatus $item) => $item->value,
                ApplicationStatus::tariffMenuStatuses(),
            ));

            return;
        }

        if ($status === 'tariff_determined') {
            $query->whereHas('invoice')
                ->where('status', '!=', ApplicationStatus::AwaitingTariff->value);

            return;
        }

        $query->where('status', $status);
    }

    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        $query->whereIn('status', [
            ApplicationStatus::AwaitingTariff->value,
            ApplicationStatus::AwaitingPayment->value,
        ]);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (! empty($filters['has_invoice'])) {
            if ($filters['has_invoice'] === 'yes') {
                $query->whereHas('invoice');
            }

            if ($filters['has_invoice'] === 'no') {
                $query->whereDoesntHave('invoice');
            }
        }
    }

    public function findDetailed(string $id): Application
    {
        return $this->query()
            ->with([
                'applicant.campus',
                'applicant.studyProgram',
                'applicant.major',
                'service',
                'hospitalUnits',
                'documents.requirement',
                'activities.performer',
                'invoice.tariff',
                'invoice.bankAccount',
                'invoice.issuer',
                'verifier',
            ])
            ->findOrFail($id);
    }

    public function exportQuery(array $params = []): Collection
    {
        $query = $this->query()->with([
            'applicant',
            'service',
            'invoice.bankAccount',
        ]);

        $this->applySearch($query, $params['search'] ?? null);
        $this->applyStatusFilter($query, $params['status'] ?? null);
        $this->applyCustomFilters($query, $params['filters'] ?? []);
        $this->applySort(
            $query,
            $params['sort'] ?? 'verification_completed_at',
            $params['direction'] ?? 'asc',
        );

        return $query->get();
    }
}
