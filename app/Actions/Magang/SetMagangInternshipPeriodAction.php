<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangPenempatanService;

class SetMagangInternshipPeriodAction extends BaseAction
{
    public function __construct(
        protected MagangPenempatanService $service,
    ) {}

    /**
     * Argumen: list<string> $pesertaIds, string $start, string $end, ?string $note.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->setInternshipPeriod(
            (array) ($arguments[0] ?? []),
            (string) ($arguments[1] ?? ''),
            (string) ($arguments[2] ?? ''),
            $arguments[3] ?? null,
        );
    }
}
