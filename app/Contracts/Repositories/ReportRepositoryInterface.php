<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ReportRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float|string>
     */
    public function summaryStats(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateApplications(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportApplications(array $params = []): Collection;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginatePayments(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportPayments(array $params = []): Collection;

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function paymentTotals(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{daily: list<array{label: string, value: float}>, monthly: list<array{label: string, value: float}>, yearly: list<array{label: string, value: float}>}
     */
    public function revenueSeries(array $filters = []): array;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateLetters(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportLetters(array $params = []): Collection;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateDocuments(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportDocuments(array $params = []): Collection;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateAuditTrail(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function exportAuditTrail(array $params = []): Collection;
}
