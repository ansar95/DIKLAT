<?php

namespace App\Actions\Verification;

use App\Actions\Concerns\BaseAction;
use App\Services\Verification\VerificationService;
use Illuminate\Http\UploadedFile;

class ReplaceRevisionDocumentAction extends BaseAction
{
    public function __construct(
        protected VerificationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$applicationId, $documentId, $file, $asSuperAdmin, $documentNumber] = [
            $arguments[0] ?? '',
            $arguments[1] ?? '',
            $arguments[2] ?? null,
            (bool) ($arguments[3] ?? true),
            $arguments[4] ?? null,
        ];

        if (! $file instanceof UploadedFile) {
            throw new \InvalidArgumentException('File unggahan tidak valid.');
        }

        return $this->service->replaceRevisionDocument(
            (string) $applicationId,
            (string) $documentId,
            $file,
            $asSuperAdmin,
            filled($documentNumber) ? trim((string) $documentNumber) : null,
        );
    }
}
