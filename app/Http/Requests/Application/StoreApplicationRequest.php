<?php

namespace App\Http\Requests\Application;

use App\Http\Requests\Application\Concerns\ApplicationFormRules;
use App\Http\Requests\Concerns\BaseFormRequest;

class StoreApplicationRequest extends BaseFormRequest
{
    use ApplicationFormRules;

    public function rules(): array
    {
        $forSubmit = (bool) $this->boolean('submit');
        $type = (string) $this->input('type', '');

        return array_merge(
            $this->baseRules($forSubmit),
            $this->typeSpecificRules($type, $forSubmit),
        );
    }

    public function messages(): array
    {
        return $this->sharedMessages();
    }

    public function attributes(): array
    {
        return $this->sharedAttributes();
    }
}
