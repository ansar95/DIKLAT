<?php

namespace App\Actions\Applicant;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Applicant\ApplicantData;
use App\Services\Applicant\ApplicantService;
use Illuminate\Http\UploadedFile;

class UpdateApplicantAction extends BaseAction
{
    public function __construct(
        protected ApplicantService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        $id = (string) ($arguments[0] ?? '');
        $data = $arguments[1] ?? [];
        $photo = $arguments[2] ?? null;
        $removePhoto = (bool) ($arguments[3] ?? false);

        $dto = $data instanceof ApplicantData
            ? $data
            : ApplicantData::fromArray($data);

        return $this->service->updateFromDto(
            $id,
            $dto,
            $photo instanceof UploadedFile ? $photo : null,
            $removePhoto,
        );
    }
}
