<?php

namespace App\Http\Requests\Master;

class UpdateTariffRequest extends StoreTariffRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['amount'] = 'sometimes|'.$rules['amount'];
        $rules['effective_date'] = 'sometimes|'.$rules['effective_date'];

        return $rules;
    }
}
