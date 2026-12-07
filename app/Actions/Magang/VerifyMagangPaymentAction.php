<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangPaymentService;
use App\Support\Enums\MagangPembayaranStatus;
use InvalidArgumentException;

class VerifyMagangPaymentAction extends BaseAction
{
    public function __construct(
        protected MagangPaymentService $service,
    ) {}

    /**
     * Argumen: string $tagihanId, array $validated {decision: approved|revision_required|rejected, notes}.
     */
    public function execute(mixed ...$arguments): mixed
    {
        $validated = $arguments[1] ?? [];
        $decision = MagangPembayaranStatus::tryFrom((string) ($validated['decision'] ?? ''))
            ?? throw new InvalidArgumentException('Keputusan verifikasi pembayaran tidak dikenal.');
        $notes = trim((string) ($validated['notes'] ?? ''));

        return $this->service->verify((string) ($arguments[0] ?? ''), $decision, $notes !== '' ? $notes : null);
    }
}
