<?php

namespace App\Livewire\Reports\Concerns;

use Livewire\WithPagination;

trait InteractsWithReportTable
{
    use InteractsWithReportFilters;
    use WithPagination;

    protected string $paginationPageName = 'page';

    public function sortBy(string $column): void
    {
        if ($this->sort === $column) {
            $this->direction = $this->direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->direction = 'asc';
        }

        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function updatingPeriod(): void
    {
        if ($this->period !== 'custom') {
            $this->period_start = '';
            $this->period_end = '';
        }

        $this->resetPage();
    }

    public function updatingModule(): void
    {
        $this->resetPage();
    }

    public function updatingUserId(): void
    {
        $this->resetPage();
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
        $this->module = '';
        $this->user_id = '';
        $this->activity_type = '';
        $this->resetPage();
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
            'page' => $this->getPage($this->paginationPageName),
            'module' => $this->module ?: null,
            'user_id' => $this->user_id ?: null,
            'activity_type' => $this->activity_type ?: null,
        ];
    }
}
