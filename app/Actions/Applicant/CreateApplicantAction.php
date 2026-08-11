<?php

namespace App\Actions\Applicant;

use App\Actions\Concerns\BaseAction;
use App\DTOs\Applicant\ApplicantData;
use App\Services\Applicant\ApplicantService;
use Illuminate\Http\UploadedFile;

class CreateApplicantAction extends BaseAction
{
    public function __construct(
        protected ApplicantService $service,
    ) {}

    public function execute(mixed ...$arguments): mixed
    {
        [$data, $photo] = [$arguments[0] ?? [], $arguments[1] ?? null];

        $dto = $data instanceof ApplicantData
            ? $data
            : ApplicantData::fromArray($data);

        return $this->service->createFromDto(
            $dto,
            $photo instanceof UploadedFile ? $photo : null,
        );
    }
}
