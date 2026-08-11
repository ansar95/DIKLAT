<?php

namespace App\Http\Requests\User;

use App\Http\Requests\Concerns\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $userId = auth()->id();
        $maxKb = (int) config('diklat.uploads.max_kb', 5120);

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.$maxKb],
            'remove_avatar' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'email_notifications' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'phone' => 'Nomor HP',
            'avatar' => 'Avatar',
            'password' => 'Password baru',
        ];
    }
}
