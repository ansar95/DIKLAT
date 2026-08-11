<?php

namespace App\Http\Requests\Permission;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $permissionId = $this->route('permission') ?? $this->route('id') ?? $this->input('id');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')->ignore($permissionId),
            ],
            'module' => ['required', 'string', 'max:80'],
            'label' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama izin',
            'module' => 'Modul',
            'label' => 'Label',
            'description' => 'Deskripsi',
            'sort_order' => 'Urutan',
        ];
    }
}
