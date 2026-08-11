<?php

namespace App\Actions\Verification;

use App\Actions\Concerns\BaseAction;
use App\Services\Verification\VerificationService;

class StartVerificationAction extends BaseAction
{
    public function __construct(
        protected VerificationService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->startVerification((string) ($arguments[0] ?? ''));
    }
}
