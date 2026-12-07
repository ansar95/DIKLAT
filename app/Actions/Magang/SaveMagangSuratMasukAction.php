<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Services\Magang\MagangSuratMasukService;
use Illuminate\Http\UploadedFile;

class SaveMagangSuratMasukAction extends BaseAction
{
    public function __construct(
        protected MagangSuratMasukService $service,
    ) {}

    /**
     * Argumen: ?string $id, array $validated, ?UploadedFile $letterFile,
     * array<int, array<string, UploadedFile|null>> $documents (per indeks peserta).
     */
    public function execute(mixed ...$arguments): mixed
    {
        [$id, $validated, $letterFile, $documents] = [
            $arguments[0] ?? null,
            $arguments[1] ?? [],
            $arguments[2] ?? null,
            $arguments[3] ?? [],
        ];

        $participants = [];

        foreach (array_values($validated['participants'] ?? []) as $index => $participant) {
            $participants[] = [
                'data' => MagangPesertaData::fromArray($participant),
                'documents' => $documents[$index] ?? [],
            ];
        }

        return $this->service->save(
            filled($id) ? (string) $id : null,
            MagangSuratMasukData::fromArray($validated),
            $letterFile instanceof UploadedFile ? $letterFile : null,
            $participants,
        );
    }
}
