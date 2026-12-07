<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangSeminarPengajuanData;
use App\Services\Magang\MagangSeminarService;

class ChooseMagangSeminarOptionAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarService $service,
    ) {}

    /**
     * Argumen: string $pesertaId, string $option (yes/no), ?MagangSeminarPengajuanData $data (wajib untuk yes).
     */
    public function execute(mixed ...$arguments): mixed
    {
        /** @var MagangSeminarPengajuanData|null $data */
        $data = $arguments[2] ?? null;

        return $this->service->choose((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''), $data);
    }
}
