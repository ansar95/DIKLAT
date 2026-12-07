<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\Services\Magang\MagangSeminarJadwalService;

class AddMagangSeminarPesertaAction extends BaseAction
{
    public function __construct(
        protected MagangSeminarJadwalService $service,
    ) {}

    /**
     * Argumen: string $jadwalId, list<string> $pesertaIds. Atomik: semua berhasil atau semua dibatalkan.
     */
    public function execute(mixed ...$arguments): mixed
    {
        return $this->service->addParticipants((string) ($arguments[0] ?? ''), (array) ($arguments[1] ?? []));
    }
}
