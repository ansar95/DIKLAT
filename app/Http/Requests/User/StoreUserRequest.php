<?php

namespace App\Http\Requests\User;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
            'is_active' => ['sometimes', 'boolean'],
            'work_unit' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'email_notifications' => ['sometimes', 'boolean'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'phone' => 'Nomor HP',
            'password' => 'Password',
            'avatar' => 'Avatar',
            'work_unit' => 'Unit kerja',
            'position' => 'Jabatan',
            'role_ids' => 'Peran',
        ];
    }
}
