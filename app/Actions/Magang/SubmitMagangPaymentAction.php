<?php

namespace App\Actions\Magang;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Magang\MagangPembayaranData;
use App\Services\Magang\MagangPaymentService;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class SubmitMagangPaymentAction extends BaseAction
{
    public function __construct(
        protected MagangPaymentService $service,
    ) {}

    /**
     * Argumen: string $tagihanId, array $validated (termasuk file UploadedFile).
     */
    public function execute(mixed ...$arguments): mixed
    {
        $validated = $arguments[1] ?? [];
        $file = $validated['file'] ?? null;

        if (! $file instanceof UploadedFile) {
            throw new InvalidArgumentException('Bukti pembayaran wajib diunggah.');
        }

        return $this->service->submit((string) ($arguments[0] ?? ''), MagangPembayaranData::fromArray($validated), $file);
    }
}
