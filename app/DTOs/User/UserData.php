<?php

namespace App\DTOs\User;

use App\DTOs\Concerns\BaseDto;

class UserData extends BaseDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $username,
        public readonly string $email,
        public readonly ?string $phone = null,
        public readonly ?string $password = null,
        public readonly ?string $avatar_path = null,
        public readonly bool $is_active = true,
        public readonly ?string $work_unit = null,
        public readonly ?string $position = null,
        public readonly bool $email_notifications = true,
        public readonly ?string $activated_at = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            name: (string) $data['name'],
            username: (string) $data['username'],
            email: (string) $data['email'],
            phone: $data['phone'] ?? null,
            password: $data['password'] ?? null,
            avatar_path: $data['avatar_path'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
            work_unit: $data['work_unit'] ?? null,
            position: $data['position'] ?? null,
            email_notifications: (bool) ($data['email_notifications'] ?? true),
            activated_at: $data['activated_at'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_path' => $this->avatar_path,
            'is_active' => $this->is_active,
            'work_unit' => $this->work_unit,
            'position' => $this->position,
            'email_notifications' => $this->email_notifications,
            'activated_at' => $this->activated_at,
        ];

        if ($this->password !== null) {
            $data['password'] = $this->password;
        }

        return $data;
    }
}
