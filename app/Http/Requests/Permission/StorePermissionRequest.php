<?php

namespace App\Http\Requests\Permission;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class StorePermissionRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')],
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
