<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPesertaData;
use App\Services\Magang\MagangVerificationService;

class SubmitMagangRevisionAction extends BaseAction
{
    public function __construct(
        protected MagangVerificationService $service,
    ) {}

    /**
     * Argumen: string $pesertaId, ?array $validatedData (data peserta bila diminta diperbaiki),
     * array<string, UploadedFile|null> $documents (per service_requirement_id).
     */
    public function execute(mixed ...$arguments): mixed
    {
        $data = $arguments[1] ?? null;

        return $this->service->submitRevision(
            (string) ($arguments[0] ?? ''),
            is_array($data) ? MagangPesertaData::fromArray($data) : null,
            $arguments[2] ?? [],
        );
    }
}
