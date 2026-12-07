<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangVerificationDecisionData;
use App\Services\Magang\MagangVerificationService;
use InvalidArgumentException;

/**
 * Keputusan akhir pendaftaran: approve, revision, atau reject.
 */
class DecideMagangRegistrationAction extends BaseAction
{
    public const APPROVE = 'approve';

    public const REVISION = 'revision';

    public const REJECT = 'reject';

    public function __construct(
        protected MagangVerificationService $service,
    ) {}

    /**
     * Argumen: string $pesertaId, array $validated {status: approve|revision|reject, notes}.
     */
    public function execute(mixed ...$arguments): mixed
    {
        $pesertaId = (string) ($arguments[0] ?? '');
        $decision = MagangVerificationDecisionData::fromArray($arguments[1] ?? []);

        return match ($decision->status) {
            self::APPROVE => $this->service->approve($pesertaId, $decision->notes),
            self::REVISION => $this->service->requestRevision($pesertaId, $decision->notes),
            self::REJECT => $this->service->reject($pesertaId, (string) $decision->notes),
            default => throw new InvalidArgumentException('Keputusan pendaftaran tidak dikenal.'),
        };
    }
}
