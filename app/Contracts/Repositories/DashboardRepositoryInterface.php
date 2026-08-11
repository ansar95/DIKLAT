<?php

namespace App\Contracts\Repositories;

use Illuminate\Support\Collection;

interface DashboardRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public function statusCounts(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float|string>
     */
    public function widgets(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsPerMonth(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByServiceType(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByCampus(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByStudyProgram(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByHospitalUnit(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: int}>
     */
    public function applicationsByStatus(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: float}>
     */
    public function revenuePerMonth(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function averageSlaDays(array $filters = []): float;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function recentActivities(array $filters = [], int $limit = 12): Collection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function recentApplications(array $filters = [], int $limit = 10): Collection;
}
