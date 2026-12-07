<?php

namespace App\Repositories;

use App\Contracts\Repositories\DashboardRepositoryInterface;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Models\Invoice;
use App\Models\IssuedLetter;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\ApplicationType;
use App\Support\Enums\InvoiceStatus;
use App\Support\Enums\LetterType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardRepository implements DashboardRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function statusCounts(array $filters = []): array
    {
        $base = $this->filteredApplications($filters);

        $byStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $research = (clone $base)->where('type', ApplicationType::ResearchPermit->value)->count();
        $dataCollection = (clone $base)->where('type', ApplicationType::DataCollectionPermit->value)->count();
        $letters = $this->filteredLetters($filters)->count();

        return [
            'total' => (clone $base)->count(),
            'draft' => (int) ($byStatus[ApplicationStatus::Draft->value] ?? 0),
            'research' => $research,
            'data_collection' => $dataCollection,
            'awaiting_verification' => (int) ($byStatus[ApplicationStatus::AwaitingVerification->value] ?? 0),
            'revision_required' => (int) ($byStatus[ApplicationStatus::RevisionRequired->value] ?? 0),
            'awaiting_tariff' => (int) ($byStatus[ApplicationStatus::AwaitingTariff->value] ?? 0),
            'awaiting_payment' => (int) ($byStatus[ApplicationStatus::AwaitingPayment->value] ?? 0)
                + (int) ($byStatus[ApplicationStatus::PaymentReuploadRequired->value] ?? 0),
            'awaiting_payment_verification' => (int) ($byStatus[ApplicationStatus::AwaitingPaymentVerification->value] ?? 0),
            'awaiting_approval' => (int) ($byStatus[ApplicationStatus::AwaitingApproval->value] ?? 0),
            'letters_issued' => $letters,
            'rejected' => (int) ($byStatus[ApplicationStatus::Rejected->value] ?? 0),
            'completed' => (int) ($byStatus[ApplicationStatus::Completed->value] ?? 0),
            'awaiting_completion_confirmation' => (int) ($byStatus[ApplicationStatus::AwaitingCompletionConfirmation->value] ?? 0)
                + (int) ($byStatus[ApplicationStatus::CompletionRevisionRequired->value] ?? 0),
            'awaiting_completion_verification' => (int) ($byStatus[ApplicationStatus::AwaitingCompletionVerification->value] ?? 0),
            'completion_letters' => $this->filteredLetters($filters, LetterType::Completion)->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float|string>
     */
    public function widgets(array $filters = []): array
    {
        $todayStart = now()->startOfDay();
        $weekStart = now()->startOfWeek();
        $monthStart = now()->startOfMonth();

        // Kartu widget periode tetap (hari/minggu/bulan) mengikuti filter dimensi,
        // tanpa mempersempit ulang lewat filter periode global.
        $dimensionFilters = collect($filters)->except(['period', 'period_start', 'period_end'])->all();
        $apps = $this->filteredApplications($dimensionFilters);

        $today = (clone $apps)->where('applications.created_at', '>=', $todayStart)->count();
        $week = (clone $apps)->where('applications.created_at', '>=', $weekStart)->count();
        $month = (clone $apps)->where('applications.created_at', '>=', $monthStart)->count();

        $revenueMonth = (float) $this->filteredPaidInvoices($dimensionFilters)
            ->where('issued_at', '>=', $monthStart)
            ->sum('total_amount');

        $avgSla = $this->averageSlaDays($filters);
        $letters = $this->filteredLetters($filters)->count();

        return [
            'today' => $today,
            'week' => $week,
            'month' => $month,
            'revenue_month' => $revenueMonth,
            'revenue_month_formatted' => 'Rp '.number_format($revenueMonth, 0, ',', '.'),
            'avg_sla_days' => $avgSla,
            'avg_sla_label' => $avgSla > 0 ? number_format($avgSla, 1).' hari' : '—',
            'letters_total' => $letters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsPerMonth(array $filters = []): array
    {
        $start = $this->periodStart($filters)?->copy()->startOfMonth()
            ?? now()->subMonths(11)->startOfMonth();
        $end = $this->periodEnd($filters)?->copy()->endOfMonth() ?? now()->endOfMonth();

        $periodExpr = $this->yearMonthExpression('applications.created_at');

        $rows = $this->filteredApplications($filters)
            ->whereBetween('applications.created_at', [$start, $end])
            ->select(DB::raw("{$periodExpr} as period"), DB::raw('COUNT(*) as aggregate'))
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('aggregate', 'period');

        $cursor = $start->copy();
        $result = [];
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m');
            $result[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'value' => (int) ($rows[$key] ?? 0),
            ];
            $cursor->addMonth();
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByServiceType(array $filters = []): array
    {
        $rows = $this->filteredApplications($filters)
            ->select('type', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        return collect(ApplicationType::cases())
            ->map(fn (ApplicationType $type) => [
                'label' => $type->label(),
                'value' => (int) ($rows[$type->value] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByCampus(array $filters = []): array
    {
        return $this->filteredApplications($filters)
            ->join('applicants', 'applicants.id', '=', 'applications.applicant_id')
            ->leftJoin('campuses', 'campuses.id', '=', 'applicants.campus_id')
            ->select(DB::raw("COALESCE(campuses.name, 'Tidak diketahui') as label"), DB::raw('COUNT(*) as value'))
            ->groupBy('label')
            ->orderByDesc('value')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['label' => (string) $row->label, 'value' => (int) $row->value])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByStudyProgram(array $filters = []): array
    {
        return $this->filteredApplications($filters)
            ->join('applicants', 'applicants.id', '=', 'applications.applicant_id')
            ->leftJoin('study_programs', 'study_programs.id', '=', 'applicants.study_program_id')
            ->select(DB::raw("COALESCE(study_programs.name, 'Tidak diketahui') as label"), DB::raw('COUNT(*) as value'))
            ->groupBy('label')
            ->orderByDesc('value')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['label' => (string) $row->label, 'value' => (int) $row->value])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByHospitalUnit(array $filters = []): array
    {
        return $this->filteredApplications($filters)
            ->join('application_hospital_unit', 'application_hospital_unit.application_id', '=', 'applications.id')
            ->join('hospital_units', 'hospital_units.id', '=', 'application_hospital_unit.hospital_unit_id')
            ->select('hospital_units.name as label', DB::raw('COUNT(DISTINCT applications.id) as value'))
            ->groupBy('hospital_units.name')
            ->orderByDesc('value')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['label' => (string) $row->label, 'value' => (int) $row->value])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByStatus(array $filters = []): array
    {
        $rows = $this->filteredApplications($filters)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(ApplicationStatus::menuStatuses())
            ->map(fn (ApplicationStatus $status) => [
                'label' => $status->label(),
                'value' => (int) ($rows[$status->value] ?? 0),
            ])
            ->filter(fn (array $row) => $row['value'] > 0)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: float}>
     */
    public function revenuePerMonth(array $filters = []): array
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
     */
    public function averageSlaDays(array $filters = []): float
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
     * @param  array<string, mixed>  $filters
     */
    public function recentActivities(array $filters = [], int $limit = 12): Collection
    {
        $query = ApplicationActivity::query()
            ->with(['application.applicant', 'application.service', 'performer'])
            ->latest('occurred_at');

        if ($this->hasApplicationFilters($filters)) {
            $ids = $this->filteredApplications($filters)->select('applications.id');
            $query->whereIn('application_id', $ids);
        }

        if ($start = $this->periodStart($filters)) {
            $query->where('occurred_at', '>=', $start);
        }
        if ($end = $this->periodEnd($filters)) {
            $query->where('occurred_at', '<=', $end);
        }

        return $query->limit($limit)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function recentApplications(array $filters = [], int $limit = 10): Collection
    {
        return $this->filteredApplications($filters)
            ->with(['applicant', 'service'])
            ->latest('created_at')
            ->limit($limit)
            ->get();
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
        if (! empty($filters['campus_id'])) {
            $query->whereHas('applicant', fn (Builder $q) => $q->where('campus_id', $filters['campus_id']));
        }
        if (! empty($filters['hospital_unit_id'])) {
            $query->whereHas('hospitalUnits', fn (Builder $q) => $q->where('hospital_units.id', $filters['hospital_unit_id']));
        }
        if (! empty($filters['owned_by_user_id'])) {
            $query->whereHas('applicant', fn (Builder $q) => $q->where('user_id', $filters['owned_by_user_id']));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredPaidInvoices(array $filters = []): Builder
    {
        $query = Invoice::query()
            ->where('status', InvoiceStatus::Paid->value)
            ->whereNull('deleted_at');

        if ($this->hasApplicationFilters($filters) || $this->periodStart($filters) || $this->periodEnd($filters)) {
            $ids = $this->filteredApplications($filters)->select('applications.id');
            $query->whereIn('application_id', $ids);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredLetters(array $filters = [], LetterType $type = LetterType::Permit): Builder
    {
        $query = IssuedLetter::query()
            ->whereNull('deleted_at')
            ->where('letter_type', $type->value);

        if ($this->hasApplicationFilters($filters)) {
            $ids = $this->filteredApplications($filters)->select('applications.id');
            $query->whereIn('application_id', $ids);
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
    protected function hasApplicationFilters(array $filters): bool
    {
        return filled($filters['type'] ?? null)
            || filled($filters['status'] ?? null)
            || filled($filters['campus_id'] ?? null)
            || filled($filters['hospital_unit_id'] ?? null)
            || filled($filters['owned_by_user_id'] ?? null)
            || filled($filters['period_start'] ?? null)
            || filled($filters['period_end'] ?? null)
            || filled($filters['period'] ?? null);
    }

    protected function yearMonthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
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
