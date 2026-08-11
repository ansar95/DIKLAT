<?php

namespace App\Services\Report;

use App\Contracts\Repositories\ReportRepositoryInterface;
use App\Models\Application;
use App\Models\Master\Campus;
use App\Models\Master\EducationLevel;
use App\Models\Master\HospitalUnit;
use App\Models\Master\Major;
use App\Models\Master\Signatory;
use App\Models\Master\StudyProgram;
use App\Models\PaymentSubmission;
use App\Models\User;
use App\Services\Concerns\BaseService;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReportService extends BaseService
{
    public function __construct(
        protected ReportRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float|string>
     */
    public function summaryStats(array $filters = []): array
    {
        return $this->repository->summaryStats($filters);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateApplications(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateApplications($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportApplications(array $params = []): Collection
    {
        return $this->repository->exportApplications($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePayments(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginatePayments($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportPayments(array $params = []): Collection
    {
        return $this->repository->exportPayments($params);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, float>
     */
    public function paymentTotals(array $filters = []): array
    {
        return $this->repository->paymentTotals($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{daily: list<array{label: string, value: float}>, monthly: list<array{label: string, value: float}>, yearly: list<array{label: string, value: float}>}
     */
    public function revenueSeries(array $filters = []): array
    {
        return $this->repository->revenueSeries($filters);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateLetters(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateLetters($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportLetters(array $params = []): Collection
    {
        return $this->repository->exportLetters($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateDocuments(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateDocuments($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportDocuments(array $params = []): Collection
    {
        return $this->repository->exportDocuments($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateAuditTrail(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateAuditTrail($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportAuditTrail(array $params = []): Collection
    {
        return $this->repository->exportAuditTrail($params);
    }

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        $verifierIds = Application::query()
            ->whereNotNull('verified_by')
            ->pluck('verified_by')
            ->merge(
                PaymentSubmission::query()
                    ->whereNotNull('verified_by')
                    ->pluck('verified_by'),
            )
            ->unique()
            ->filter()
            ->values();

        $verifiers = $verifierIds->isNotEmpty()
            ? User::query()
                ->whereIn('id', $verifierIds)
                ->orderBy('name')
                ->get(['id', 'name'])
            : User::query()
                ->where('is_active', true)
                ->whereHas('roles')
                ->orderBy('name')
                ->get(['id', 'name']);

        return [
            'campuses' => Campus::query()->active()->orderBy('name')->get(['id', 'name']),
            'studyPrograms' => StudyProgram::query()->active()->orderBy('name')->get(['id', 'name', 'campus_id']),
            'majors' => Major::query()->active()->orderBy('name')->get(['id', 'name']),
            'educationLevels' => EducationLevel::query()->active()->orderBy('name')->get(['id', 'name']),
            'hospitalUnits' => HospitalUnit::query()->active()->orderBy('name')->get(['id', 'name']),
            'verifiers' => $verifiers,
            'signatories' => Signatory::query()->active()->orderBy('name')->get(['id', 'name', 'position']),
            'statuses' => collect(ApplicationStatus::menuStatuses())
                ->map(fn (ApplicationStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->values()
                ->all(),
            'types' => collect(ApplicationType::cases())
                ->map(fn (ApplicationType $type) => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ])
                ->values()
                ->all(),
            'periods' => [
                ['value' => 'today', 'label' => 'Hari ini'],
                ['value' => 'week', 'label' => 'Minggu ini'],
                ['value' => 'month', 'label' => 'Bulan ini'],
                ['value' => 'year', 'label' => 'Tahun ini'],
                ['value' => 'last_30', 'label' => '30 hari terakhir'],
                ['value' => 'last_12_months', 'label' => '12 bulan terakhir'],
                ['value' => 'custom', 'label' => 'Rentang kustom'],
            ],
            'auditModules' => [
                ['value' => '', 'label' => 'Semua (Permohonan & Pemohon)'],
                ['value' => 'Permohonan', 'label' => 'Permohonan'],
                ['value' => 'Pemohon', 'label' => 'Pemohon'],
                ['value' => 'Autentikasi', 'label' => 'Autentikasi'],
            ],
        ];
    }
}
