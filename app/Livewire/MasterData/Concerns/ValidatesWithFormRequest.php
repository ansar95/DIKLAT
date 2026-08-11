<?php

namespace App\Livewire\MasterData\Concerns;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

trait ValidatesWithFormRequest
{
    /**
     * @param  class-string<FormRequest>  $formRequestClass
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function validateFormRequest(string $formRequestClass, array $data): array
    {
        /** @var FormRequest $formRequest */
        $formRequest = $formRequestClass::createFrom(request());
        $formRequest->setContainer(app());
        $formRequest->setRedirector(app('redirect'));
        $formRequest->merge($data);

        $validator = Validator::make(
            $data,
            $formRequest->rules(),
            $formRequest->messages(),
            $formRequest->attributes()
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
