<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface PaymentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateAwaiting(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateHistory(array $params = []): LengthAwarePaginator;

    public function findInvoiceDetailed(string $invoiceId): Model;

    public function findSubmissionDetailed(string $submissionId): Model;
}
