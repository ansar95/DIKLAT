<?php

namespace App\Livewire\Reports\Concerns;

use App\Services\Report\ReportService;
use Livewire\Attributes\Url;

trait InteractsWithReportFilters
{
    #[Url]
    public string $period = 'last_12_months';

    #[Url]
    public string $period_start = '';

    #[Url]
    public string $period_end = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $campus_id = '';

    #[Url]
    public string $study_program_id = '';

    #[Url]
    public string $major_id = '';

    #[Url]
    public string $education_level_id = '';

    #[Url]
    public string $hospital_unit_id = '';

    #[Url]
    public string $verified_by = '';

    #[Url]
    public string $signatory_id = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $sort = '';

    #[Url]
    public string $direction = 'desc';

    #[Url]
    public int $per_page = 0;

    #[Url]
    public int $page = 1;

    #[Url]
    public string $module = '';

    #[Url]
    public string $user_id = '';

    #[Url]
    public string $activity_type = '';

    public function bootInteractsWithReportFilters(): void
    {
        if ($this->per_page <= 0) {
            $this->per_page = (int) config('diklat.pagination.default', 15);
        }
    }

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom') {
            $this->period_start = '';
            $this->period_end = '';
        }
    }

    public function resetFilters(): void
    {
        $this->period = 'last_12_months';
        $this->period_start = '';
        $this->period_end = '';
        $this->type = '';
        $this->status = '';
        $this->campus_id = '';
        $this->study_program_id = '';
        $this->major_id = '';
        $this->education_level_id = '';
        $this->hospital_unit_id = '';
        $this->verified_by = '';
        $this->signatory_id = '';
        $this->search = '';
        $this->sort = '';
        $this->direction = 'desc';
        $this->per_page = (int) config('diklat.pagination.default', 15);
        $this->page = 1;
        $this->module = '';
        $this->user_id = '';
        $this->activity_type = '';
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'period' => $this->period === 'custom' ? null : $this->period,
            'period_start' => $this->period_start ?: null,
            'period_end' => $this->period_end ?: null,
            'type' => $this->type ?: null,
            'status' => $this->status ?: null,
            'campus_id' => $this->campus_id ?: null,
            'study_program_id' => $this->study_program_id ?: null,
            'major_id' => $this->major_id ?: null,
            'education_level_id' => $this->education_level_id ?: null,
            'hospital_unit_id' => $this->hospital_unit_id ?: null,
            'verified_by' => $this->verified_by ?: null,
            'signatory_id' => $this->signatory_id ?: null,
            'search' => $this->search ?: null,
            'sort' => $this->sort ?: null,
            'direction' => $this->direction ?: 'desc',
            'per_page' => $this->per_page > 0 ? $this->per_page : (int) config('diklat.pagination.default', 15),
            'page' => max(1, $this->page),
            'module' => $this->module ?: null,
            'user_id' => $this->user_id ?: null,
            'activity_type' => $this->activity_type ?: null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filterOptions(ReportService $service): array
    {
        return $service->filterOptions();
    }
}
