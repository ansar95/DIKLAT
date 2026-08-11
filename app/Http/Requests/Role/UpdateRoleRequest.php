<?php

namespace App\Http\Requests\Role;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $roleId = $this->route('role') ?? $this->route('id') ?? $this->input('id');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->ignore($roleId),
            ],
            'label' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama peran',
            'label' => 'Label',
            'description' => 'Deskripsi',
            'color' => 'Warna',
        ];
    }
}
