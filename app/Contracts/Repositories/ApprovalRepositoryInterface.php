<?php

namespace App\Contracts\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface ApprovalRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateFiltered(array $params = []): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $params
     */
    public function forExport(array $params = []): Collection;

    /**
     * @param  array<string, mixed>  $params
     */
    public function paginateLetters(array $params = []): LengthAwarePaginator;

    public function findApplicationDetailed(string $applicationId): Model;

    public function findLetterDetailed(string $letterId): Model;

    public function findLetterByVerificationUuid(string $uuid): ?Model;
}
