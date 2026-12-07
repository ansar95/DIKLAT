<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangKehadiranData;
use App\Services\Magang\MagangOrientasiService;

class RecordMagangKehadiranAction extends BaseAction
{
    public function __construct(
        protected MagangOrientasiService $service,
    ) {}

    /**
     * Argumen: string $keikutsertaanId, MagangKehadiranData $data.
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangKehadiranData $data */
        $data = $arguments[1];

        return $this->service->recordAttendance((string) ($arguments[0] ?? ''), $data);
    }
}
