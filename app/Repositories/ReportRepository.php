<?php

namespace App\Repositories;

use App\Contracts\Repositories\ReportRepositoryInterface;
use App\Models\ApplicantActivity;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Models\ApplicationDocument;
use App\Models\Invoice;
use App\Models\IssuedLetter;
use App\Models\LoginLog;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\InvoiceStatus;
use App\Support\Enums\LetterType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class ReportRepository implements ReportRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float|string>
     */
    public function summaryStats(array $filters = []): array
    {
        $base = $this->filteredApplications($filters);
        $byStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $research = (clone $base)->where('type', ApplicationType::ResearchPermit->value)->count();
        $dataCollection = (clone $base)->where('type', ApplicationType::DataCollectionPermit->value)->count();
        $letters = $this->filteredLetters(array_merge($filters, ['letter_type' => LetterType::Permit->value]))->count();
        $revenue = (float) $this->filteredPaidInvoices($filters)->sum('total_amount');
        $rejected = (int) ($byStatus[ApplicationStatus::Rejected->value] ?? 0);
        $revisionRequired = (int) ($byStatus[ApplicationStatus::RevisionRequired->value] ?? 0);
        $avgSla = $this->averageSlaDays($filters);

        return [
            'total' => (clone $base)->count(),
            'research' => $research,
            'data_collection' => $dataCollection,
            'letters_issued' => $letters,
            'revenue' => $revenue,
            'revenue_formatted' => 'Rp '.number_format($revenue, 0, ',', '.'),
            'rejected' => $rejected,
            'revision_required' => $revisionRequired,
            'avg_sla_days' => $avgSla,
            'avg_sla_label' => $avgSla > 0 ? number_format($avgSla, 1).' hari' : '—',
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateApplications(array $params = []): LengthAwarePaginator
    {
        $query = $this->applicationReportQuery($params);

        return $query->paginate(
            (int) ($params['per_page'] ?? config('diklat.pagination.default', 15)),
            ['*'],
            'page',
            (int) ($params['page'] ?? 1),
        )->through(fn (Application $application) => $this->enrichApplicationRow($application));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportApplications(array $params = []): Collection
    {
        return $this->applicationReportQuery($params)
            ->get()
            ->map(fn (Application $application) => $this->enrichApplicationRow($application));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePayments(array $params = []): LengthAwarePaginator
    {
        $query = $this->invoiceReportQuery($params);

        return $query->paginate(
            (int) ($params['per_page'] ?? config('diklat.pagination.default', 15)),
            ['*'],
            'page',
            (int) ($params['page'] ?? 1),
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportPayments(array $params = []): Collection
    {
        return $this->invoiceReportQuery($params)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, float>
     */
    public function paymentTotals(array $filters = []): array
    {
        $base = $this->filteredInvoices($filters);

        return [
            'total_billed' => (float) (clone $base)->sum('total_amount'),
            'total_paid' => (float) (clone $base)->where('status', InvoiceStatus::Paid->value)->sum('total_amount'),
            'total_unpaid' => (float) (clone $base)->where('status', '!=', InvoiceStatus::Paid->value)->sum('total_amount'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{daily: list<array{label: string, value: float}>, monthly: list<array{label: string, value: float}>, yearly: list<array{label: string, value: float}>}
     */
    public function revenueSeries(array $filters = []): array
    {
        return [
            'daily' => $this->revenueDailySeries($filters),
            'monthly' => $this->revenueMonthlySeries($filters),
            'yearly' => $this->revenueYearlySeries($filters),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateLetters(array $params = []): LengthAwarePaginator
    {
        $query = $this->letterReportQuery($params);

        return $query->paginate(
            (int) ($params['per_page'] ?? config('diklat.pagination.default', 15)),
            ['*'],
            'page',
            (int) ($params['page'] ?? 1),
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportLetters(array $params = []): Collection
    {
        return $this->letterReportQuery($params)->get();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateDocuments(array $params = []): LengthAwarePaginator
    {
        $query = $this->documentReportQuery($params);

        return $query->paginate(
            (int) ($params['per_page'] ?? config('diklat.pagination.default', 15)),
            ['*'],
            'page',
            (int) ($params['page'] ?? 1),
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportDocuments(array $params = []): Collection
    {
        return $this->documentReportQuery($params)->get();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateAuditTrail(array $params = []): LengthAwarePaginator
    {
        $module = $params['module'] ?? null;
        $perPage = (int) ($params['per_page'] ?? config('diklat.pagination.default', 15));
        $page = (int) ($params['page'] ?? 1);

        if ($this->isLoginAuditModule($module)) {
            return $this->paginateLoginAuditTrail($params, $perPage, $page);
        }

        if ($module === 'applicant' || $module === 'Pemohon') {
            return $this->paginateApplicantAuditTrail($params, $perPage, $page);
        }

        if ($module === 'Permohonan') {
            return $this->paginateApplicationAuditTrail($params, $perPage, $page);
        }

        if (filled($module)) {
            return $this->paginateApplicationAuditTrail($params, $perPage, $page);
        }

        $applicationRows = $this->applicationAuditRows($params);
        $applicantRows = $this->applicantAuditRows($params);

        $merged = $applicationRows
            ->concat($applicantRows)
            ->sortByDesc(fn (stdClass $row) => $row->occurred_at)
            ->values();

        return $this->paginateCollection($merged, $perPage, $page);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportAuditTrail(array $params = []): Collection
    {
        $module = $params['module'] ?? null;

        if ($this->isLoginAuditModule($module)) {
            return $this->loginAuditQuery($params)
                ->get()
                ->map(fn (LoginLog $log) => $this->mapLoginAuditRow($log));
        }

        if ($module === 'applicant' || $module === 'Pemohon') {
            return $this->applicantAuditQuery($params)
                ->get()
                ->map(fn (ApplicantActivity $activity) => $this->mapApplicantAuditRow($activity));
        }

        if ($module === 'Permohonan' || filled($module)) {
            return $this->applicationAuditQuery($params)
                ->get()
                ->map(fn (ApplicationActivity $activity) => $this->mapApplicationAuditRow($activity));
        }

        $applicationRows = $this->applicationAuditRows($params);
        $applicantRows = $this->applicantAuditRows($params);

        return $applicationRows
            ->concat($applicantRows)
            ->sortByDesc(fn (stdClass $row) => $row->occurred_at)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applicationReportQuery(array $params): Builder
    {
        $query = $this->filteredApplications($params)
            ->with([
                'applicant.campus',
                'applicant.studyProgram',
                'applicant.major',
                'applicant.educationLevel',
                'service',
                'verifier',
                'issuedLetter',
                'activities' => fn ($relation) => $relation->with('performer')->latest('occurred_at')->limit(1),
            ]);

        if (! empty($params['search'])) {
            $query->search($params['search']);
        }

        $this->applyApplicationSort($query, $params['sort'] ?? 'created_at', $params['direction'] ?? 'desc');

        return $query;
    }

    protected function enrichApplicationRow(Application $application): Application
    {
        if ($application->isPermitIssued()
            && $application->issuedLetter
            && $application->submitted_at
            && $application->issuedLetter->issued_at) {
            $application->setAttribute(
                'completion_days',
                round($application->submitted_at->diffInDays($application->issuedLetter->issued_at), 1),
            );
        } else {
            $application->setAttribute('completion_days', null);
        }

        $latestActivity = $application->relationLoaded('activities')
            ? $application->activities->first()
            : null;

        $application->setAttribute('last_petugas', $latestActivity?->performer?->name ?? '—');

        return $application;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function invoiceReportQuery(array $params): Builder
    {
        $query = $this->filteredInvoices($params)
            ->with([
                'application.applicant.campus',
                'application.applicant.studyProgram',
                'application.service',
                'paymentSubmission.verifier',
            ]);

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('invoice_number', 'like', "%{$term}%")
                    ->orWhereHas('application', fn (Builder $q) => $q
                        ->where('registration_number', 'like', "%{$term}%")
                        ->orWhere('title', 'like', "%{$term}%")
                        ->orWhereHas('applicant', fn (Builder $aq) => $aq->where('full_name', 'like', "%{$term}%")));
            });
        }

        $sort = $params['sort'] ?? 'issued_at';
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['issued_at', 'due_at', 'total_amount', 'invoice_number', 'status', 'created_at'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'issued_at', $direction);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function letterReportQuery(array $params): Builder
    {
        $query = $this->filteredLetters($params)
            ->with([
                'application.applicant.campus',
                'application.applicant.studyProgram',
                'signatory',
            ]);

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('letter_number', 'like', "%{$term}%")
                    ->orWhereHas('application', fn (Builder $q) => $q
                        ->where('registration_number', 'like', "%{$term}%")
                        ->orWhereHas('applicant', fn (Builder $aq) => $aq->where('full_name', 'like', "%{$term}%")));
            });
        }

        $sort = $params['sort'] ?? 'issued_at';
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['issued_at', 'letter_number', 'status', 'created_at'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'issued_at', $direction);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function documentReportQuery(array $params): Builder
    {
        $query = $this->filteredDocuments($params)
            ->with([
                'application.applicant.campus',
                'application.applicant.studyProgram',
                'requirement',
                'uploader',
                'verifier',
            ]);

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('original_name', 'like', "%{$term}%")
                    ->orWhereHas('application', fn (Builder $q) => $q
                        ->where('registration_number', 'like', "%{$term}%")
                        ->orWhereHas('applicant', fn (Builder $aq) => $aq->where('full_name', 'like', "%{$term}%")))
                    ->orWhereHas('requirement', fn (Builder $rq) => $rq->where('name', 'like', "%{$term}%"));
            });
        }

        $sort = $params['sort'] ?? 'created_at';
        $direction = strtolower((string) ($params['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = ['created_at', 'original_name', 'verification_status', 'verified_at', 'file_size'];
        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'created_at', $direction);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredApplications(array $filters = []): Builder
    {
        $query = Application::query()->whereNull('applications.deleted_at');

        if ($start = $this->periodStart($filters)) {
            $query->where('applications.created_at', '>=', $start);
        }
        if ($end = $this->periodEnd($filters)) {
            $query->where('applications.created_at', '<=', $end);
        }
        if (! empty($filters['type'])) {
            $query->where('applications.type', $filters['type']);
        }
        if (! empty($filters['status'])) {
            $query->where('applications.status', $filters['status']);
        }
        if (! empty($filters['verified_by'])) {
            $query->where('applications.verified_by', $filters['verified_by']);
        }
        if (! empty($filters['campus_id'])) {
            $query->whereHas('applicant', fn (Builder $q) => $q->where('campus_id', $filters['campus_id']));
        }
        if (! empty($filters['study_program_id'])) {
            $query->whereHas('applicant', fn (Builder $q) => $q->where('study_program_id', $filters['study_program_id']));
        }
        if (! empty($filters['major_id'])) {
            $query->whereHas('applicant', fn (Builder $q) => $q->where('major_id', $filters['major_id']));
        }
        if (! empty($filters['education_level_id'])) {
            $query->whereHas('applicant', fn (Builder $q) => $q->where('education_level_id', $filters['education_level_id']));
        }
        if (! empty($filters['hospital_unit_id'])) {
            $query->whereHas('hospitalUnits', fn (Builder $q) => $q->where('hospital_units.id', $filters['hospital_unit_id']));
        }
        if (! empty($filters['signatory_id'])) {
            $query->whereHas('issuedLetter', fn (Builder $q) => $q->where('signatory_id', $filters['signatory_id']));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredInvoices(array $filters = []): Builder
    {
        $query = Invoice::query()->whereNull('invoices.deleted_at');

        if ($this->hasApplicationFilters($filters)) {
            $ids = $this->filteredApplications($filters)->select('applications.id');
            $query->whereIn('application_id', $ids);
        }

        if ($start = $this->periodStart($filters)) {
            $query->where('invoices.issued_at', '>=', $start);
        }
        if ($end = $this->periodEnd($filters)) {
            $query->where('invoices.issued_at', '<=', $end);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredPaidInvoices(array $filters = []): Builder
    {
        return $this->filteredInvoices($filters)
            ->where('status', InvoiceStatus::Paid->value);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredLetters(array $filters = []): Builder
    {
        $query = IssuedLetter::query()->whereNull('issued_letters.deleted_at');

        if ($this->hasApplicationFilters($filters)) {
            $ids = $this->filteredApplications($filters)->select('applications.id');
            $query->whereIn('application_id', $ids);
        }

        if (! empty($filters['signatory_id'])) {
            $query->where('signatory_id', $filters['signatory_id']);
        }

        if (! empty($filters['letter_type'])) {
            $query->where('issued_letters.letter_type', $filters['letter_type']);
        }

        if ($start = $this->periodStart($filters)) {
            $query->where('issued_at', '>=', $start);
        }
        if ($end = $this->periodEnd($filters)) {
            $query->where('issued_at', '<=', $end);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredDocuments(array $filters = []): Builder
    {
        $query = ApplicationDocument::query()->whereNull('application_documents.deleted_at');

        if ($this->hasApplicationFilters($filters)) {
            $query->whereHas('application', fn (Builder $q) => $q->whereIn(
                'applications.id',
                $this->filteredApplications($filters)->select('applications.id'),
            ));
        }

        if ($start = $this->periodStart($filters)) {
            $query->where('application_documents.created_at', '>=', $start);
        }
        if ($end = $this->periodEnd($filters)) {
            $query->where('application_documents.created_at', '<=', $end);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: float}>
     */
    protected function revenueDailySeries(array $filters): array
    {
        $start = $this->periodStart($filters)?->copy()->startOfDay()
            ?? now()->subDays(29)->startOfDay();
        $end = $this->periodEnd($filters)?->copy()->endOfDay() ?? now()->endOfDay();

        $periodExpr = $this->dateExpression('issued_at');

        $rows = $this->filteredPaidInvoices($filters)
            ->whereBetween('issued_at', [$start, $end])
            ->select(DB::raw("{$periodExpr} as period"), DB::raw('SUM(total_amount) as aggregate'))
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('aggregate', 'period');

        $cursor = $start->copy();
        $result = [];
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m-d');
            $result[] = [
                'label' => $cursor->translatedFormat('d M'),
                'value' => (float) ($rows[$key] ?? 0),
            ];
            $cursor->addDay();
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: float}>
     */
    protected function revenueMonthlySeries(array $filters): array
    {
        $start = $this->periodStart($filters)?->copy()->startOfMonth()
            ?? now()->subMonths(11)->startOfMonth();
        $end = $this->periodEnd($filters)?->copy()->endOfMonth() ?? now()->endOfMonth();

        $periodExpr = $this->yearMonthExpression('issued_at');

        $rows = $this->filteredPaidInvoices($filters)
            ->whereBetween('issued_at', [$start, $end])
            ->select(DB::raw("{$periodExpr} as period"), DB::raw('SUM(total_amount) as aggregate'))
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('aggregate', 'period');

        $cursor = $start->copy();
        $result = [];
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m');
            $result[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'value' => (float) ($rows[$key] ?? 0),
            ];
            $cursor->addMonth();
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: float}>
     */
    protected function revenueYearlySeries(array $filters): array
    {
        $end = $this->periodEnd($filters)?->copy()->endOfYear() ?? now()->endOfYear();
        $start = $this->periodStart($filters)?->copy()->startOfYear()
            ?? now()->subYears(4)->startOfYear();

        $periodExpr = $this->yearExpression('issued_at');

        $rows = $this->filteredPaidInvoices($filters)
            ->whereBetween('issued_at', [$start, $end])
            ->select(DB::raw("{$periodExpr} as period"), DB::raw('SUM(total_amount) as aggregate'))
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('aggregate', 'period');

        $cursor = $start->copy();
        $result = [];
        while ($cursor <= $end) {
            $key = $cursor->format('Y');
            $result[] = [
                'label' => $key,
                'value' => (float) ($rows[$key] ?? 0),
            ];
            $cursor->addYear();
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function averageSlaDays(array $filters): float
    {
        $query = $this->filteredApplications($filters)
            ->whereIn('applications.status', array_map(
                fn (ApplicationStatus $status) => $status->value,
                ApplicationStatus::permitIssuedStatuses(),
            ))
            ->join('issued_letters', 'issued_letters.application_id', '=', 'applications.id')
            ->where('issued_letters.letter_type', LetterType::Permit->value)
            ->whereNotNull('applications.submitted_at')
            ->whereNull('issued_letters.deleted_at')
            ->selectRaw($this->averageSlaExpression().' as avg_days');

        $avg = (float) ($query->value('avg_days') ?? 0);

        return round(max(0, $avg), 1);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applicationAuditQuery(array $params): Builder
    {
        $query = ApplicationActivity::query()
            ->with(['performer', 'application']);

        $this->applyAuditPeriod($query, $params, 'occurred_at');

        if (! empty($params['user_id'])) {
            $query->where('performed_by', $params['user_id']);
        }

        if (! empty($params['activity_type'])) {
            $query->where('type', $params['activity_type']);
        }

        if ($this->hasApplicationFilters($params)) {
            $ids = $this->filteredApplications($params)->select('applications.id');
            $query->whereIn('application_id', $ids);
        }

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('application', fn (Builder $q) => $q->where('registration_number', 'like', "%{$term}%"))
                    ->orWhereHas('performer', fn (Builder $q) => $q->where('name', 'like', "%{$term}%"));
            });
        }

        return $query->latest('occurred_at');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applicantAuditQuery(array $params): Builder
    {
        $query = ApplicantActivity::query()
            ->with([
                'performer',
                'applicant.applications' => fn ($relation) => $relation->latest()->limit(1),
            ]);

        $this->applyAuditPeriod($query, $params, 'occurred_at');

        if (! empty($params['user_id'])) {
            $query->where('performed_by', $params['user_id']);
        }

        if (! empty($params['activity_type'])) {
            $query->where('type', $params['activity_type']);
        }

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('applicant', fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%"))
                    ->orWhereHas('performer', fn (Builder $q) => $q->where('name', 'like', "%{$term}%"));
            });
        }

        return $query->latest('occurred_at');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function loginAuditQuery(array $params): Builder
    {
        $query = LoginLog::query()->with(['user']);

        $this->applyAuditPeriod($query, $params, 'logged_in_at');

        if (! empty($params['user_id'])) {
            $query->where('user_id', $params['user_id']);
        }

        if (! empty($params['search'])) {
            $term = $params['search'];
            $query->where(function (Builder $builder) use ($term): void {
                foreach (['name', 'username', 'email', 'ip_address', 'browser', 'platform'] as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $builder->{$method}($column, 'like', "%{$term}%");
                }
            });
        }

        return $query->latest('logged_in_at');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applicationAuditRows(array $params): Collection
    {
        return $this->applicationAuditQuery($params)
            ->get()
            ->map(fn (ApplicationActivity $activity) => $this->mapApplicationAuditRow($activity));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applicantAuditRows(array $params): Collection
    {
        return $this->applicantAuditQuery($params)
            ->get()
            ->map(fn (ApplicantActivity $activity) => $this->mapApplicantAuditRow($activity));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function paginateApplicationAuditTrail(array $params, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->applicationAuditQuery($params)
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn (ApplicationActivity $activity) => $this->mapApplicationAuditRow($activity));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function paginateApplicantAuditTrail(array $params, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->applicantAuditQuery($params)
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn (ApplicantActivity $activity) => $this->mapApplicantAuditRow($activity));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function paginateLoginAuditTrail(array $params, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->loginAuditQuery($params)
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn (LoginLog $log) => $this->mapLoginAuditRow($log));
    }

    protected function mapApplicationAuditRow(ApplicationActivity $activity): stdClass
    {
        $row = new stdClass;
        $row->occurred_at = $activity->occurred_at;
        $row->user_name = $activity->performer?->name ?? 'Sistem';
        $row->module = 'Permohonan';
        $row->activity = $activity->type?->label() ?? ($activity->title ?: 'Aktivitas');
        $row->registration_number = $activity->application?->registration_number;
        $row->ip_address = $activity->ip_address;
        $row->browser = $this->parseBrowser($activity->user_agent);
        $row->result = $activity->title ?: ($activity->description ?? '—');

        return $row;
    }

    protected function mapApplicantAuditRow(ApplicantActivity $activity): stdClass
    {
        $row = new stdClass;
        $row->occurred_at = $activity->occurred_at;
        $row->user_name = $activity->performer?->name ?? 'Sistem';
        $row->module = 'Pemohon';
        $row->activity = $activity->type?->label() ?? ($activity->title ?: 'Aktivitas');
        $row->registration_number = $activity->applicant?->applications->first()?->registration_number;
        $row->ip_address = $activity->ip_address;
        $row->browser = $this->parseBrowser($activity->user_agent);
        $row->result = $activity->title ?: ($activity->description ?? '—');

        return $row;
    }

    protected function mapLoginAuditRow(LoginLog $log): stdClass
    {
        $row = new stdClass;
        $row->occurred_at = $log->logged_in_at;
        $row->user_name = $log->name ?: ($log->user?->name ?? $log->username ?? '—');
        $row->module = 'Autentikasi';
        $row->activity = 'Login';
        $row->registration_number = null;
        $row->ip_address = $log->ip_address;
        $row->browser = $log->browser ?: $this->parseBrowser($log->user_agent);
        $row->result = $log->status?->label() ?? ($log->notes ?: '—');

        return $row;
    }

    protected function paginateCollection(Collection $items, int $perPage, int $page): LengthAwarePaginator
    {
        $total = $items->count();
        $slice = $items->forPage($page, $perPage)->values();

        return new Paginator(
            $slice,
            $total,
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    protected function applyApplicationSort(Builder $query, string $sort, string $direction): void
    {
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';
        $allowed = [
            'registration_number',
            'title',
            'type',
            'status',
            'submitted_at',
            'created_at',
            'updated_at',
        ];

        $query->orderBy(in_array($sort, $allowed, true) ? $sort : 'created_at', $direction);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function applyAuditPeriod(Builder $query, array $params, string $column): void
    {
        if ($start = $this->periodStart($params)) {
            $query->where($column, '>=', $start);
        }
        if ($end = $this->periodEnd($params)) {
            $query->where($column, '<=', $end);
        }
    }

    protected function isLoginAuditModule(?string $module): bool
    {
        return in_array($module, ['login', 'Autentikasi', 'autentikasi'], true);
    }

    protected function parseBrowser(?string $userAgent): ?string
    {
        if (blank($userAgent)) {
            return null;
        }

        return match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/') => 'Safari',
            str_contains($userAgent, 'Opera') || str_contains($userAgent, 'OPR/') => 'Opera',
            default => mb_substr($userAgent, 0, 80),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function hasApplicationFilters(array $filters): bool
    {
        return filled($filters['type'] ?? null)
            || filled($filters['status'] ?? null)
            || filled($filters['campus_id'] ?? null)
            || filled($filters['study_program_id'] ?? null)
            || filled($filters['major_id'] ?? null)
            || filled($filters['education_level_id'] ?? null)
            || filled($filters['hospital_unit_id'] ?? null)
            || filled($filters['verified_by'] ?? null)
            || filled($filters['signatory_id'] ?? null)
            || filled($filters['period_start'] ?? null)
            || filled($filters['period_end'] ?? null)
            || filled($filters['period'] ?? null);
    }

    protected function dateExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d', {$column})",
            default => "DATE_FORMAT({$column}, '%Y-%m-%d')",
        };
    }

    protected function yearMonthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    protected function yearExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y', {$column})",
            default => "DATE_FORMAT({$column}, '%Y')",
        };
    }

    protected function averageSlaExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => 'AVG((julianday(issued_letters.issued_at) - julianday(applications.submitted_at)))',
            default => 'AVG(TIMESTAMPDIFF(HOUR, applications.submitted_at, issued_letters.issued_at) / 24)',
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function periodStart(array $filters): ?Carbon
    {
        if (! empty($filters['period_start'])) {
            return Carbon::parse($filters['period_start'])->startOfDay();
        }

        return match ($filters['period'] ?? null) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            'year' => now()->startOfYear(),
            'last_30' => now()->subDays(30)->startOfDay(),
            'last_12_months' => now()->subMonths(11)->startOfMonth(),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function periodEnd(array $filters): ?Carbon
    {
        if (! empty($filters['period_end'])) {
            return Carbon::parse($filters['period_end'])->endOfDay();
        }

        return match ($filters['period'] ?? null) {
            'today', 'week', 'month', 'year', 'last_30', 'last_12_months' => now()->endOfDay(),
            default => null,
        };
    }
}
