<?php

namespace App\Http\Requests\Magang;

use App\Http\Requests\Concerns\BaseFormRequest;

class SaveMagangPortalAccountRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => ':attribute harus berupa alamat email yang valid.',
            'max' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama penanggung jawab',
            'email' => 'Email',
            'phone' => 'Nomor HP',
        ];
    }
}
