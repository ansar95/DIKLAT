<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSuratSelesaiService;

class SaveMagangSuratSelesaiDraftAction extends BaseAction
{
    public function __construct(
        protected MagangSuratSelesaiService $service,
    ) {}

    /**
     * Argumen: string $pesertaId, string $signatoryId.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->saveDraft((string) ($arguments[0] ?? ''), (string) ($arguments[1] ?? ''));
    }
}
