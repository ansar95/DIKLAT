<?php

namespace App\Http\Requests\User;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);
        $userId = $this->route('user') ?? $this->route('id') ?? $this->input('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
            'remove_avatar' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'work_unit' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'email_notifications' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'username' => 'Username',
            'email' => 'Email',
            'phone' => 'Nomor HP',
            'avatar' => 'Avatar',
            'work_unit' => 'Unit kerja',
            'position' => 'Jabatan',
        ];
    }
}
