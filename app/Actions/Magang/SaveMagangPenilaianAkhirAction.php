<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPenilaianAkhirData;
use App\Services\Magang\MagangPenilaianAkhirService;

class SaveMagangPenilaianAkhirAction extends BaseAction
{
    public function __construct(
        protected MagangPenilaianAkhirService $service,
    ) {}

    /**
     * Argumen: pesertaId, array data (sudah tervalidasi), finalize (bool).
     */
    public function execute(mixed ...$arguments): mixed
    {
        [$pesertaId, $data] = $arguments;
        $finalize = (bool) ($arguments[2] ?? false);
        $dto = MagangPenilaianAkhirData::fromArray($data);

        return $finalize
            ? $this->service->finalize($pesertaId, $dto)
            : $this->service->saveDraft($pesertaId, $dto);
    }
}
