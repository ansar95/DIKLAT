<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangVerificationDecisionData;
use App\Services\Magang\MagangVerificationService;

/**
 * Verifikasi satu item pendaftaran: data peserta atau satu dokumen persyaratan.
 */
class VerifyMagangItemAction extends BaseAction
{
    public const TARGET_DATA = 'data';

    public const TARGET_DOCUMENT = 'document';

    public function __construct(
        protected MagangVerificationService $service,
    ) {}

    /**
     * Argumen: string $target (data|document), string $id (peserta/dokumen), array $validated {status, notes}.
     */
    public function execute(mixed ...$arguments): mixed
    {
        [$target, $id, $validated] = [$arguments[0] ?? '', (string) ($arguments[1] ?? ''), $arguments[2] ?? []];
        $decision = MagangVerificationDecisionData::fromArray($validated);

        return $target === self::TARGET_DATA
            ? $this->service->verifyData($id, $decision)
            : $this->service->verifyDocument($id, $decision);
    }
}
