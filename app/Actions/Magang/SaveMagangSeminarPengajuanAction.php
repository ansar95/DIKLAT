<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangSeminarPengajuanData;
use App\Services\Magang\MagangSeminarService;

class SaveMagangSeminarPengajuanAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarService $service,
    ) {}

    /**
     * Argumen: string $pengajuanId, MagangSeminarPengajuanData $data. Perlu Revisi → diajukan ulang.
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangSeminarPengajuanData $data */
        $data = $arguments[1];

        return $this->service->save((string) ($arguments[0] ?? ''), $data);
    }
}
