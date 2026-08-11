<?php

namespace App\DTOs\Applicant;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\Gender;

class ApplicantData extends BaseDto
{
    public function __construct(
        public readonly string $full_name,
        public readonly string $birth_place,
        public readonly string $birth_date,
        public readonly string $gender,
        public readonly string $domicile_address,
        public readonly string $identity_address,
        public readonly string $campus_id,
        public readonly string $education_level_id,
        public readonly string $study_program_id,
        public readonly string $major_id,
        public readonly string $email,
        public readonly string $phone,
        public readonly ?string $nim = null,
        public readonly ?string $photo_path = null,
        public readonly bool $is_active = true,
        public readonly ?string $internal_notes = null,
        public readonly ?int $user_id = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            full_name: (string) $data['full_name'],
            birth_place: (string) $data['birth_place'],
            birth_date: (string) $data['birth_date'],
            gender: $data['gender'] instanceof Gender ? $data['gender']->value : (string) $data['gender'],
            domicile_address: (string) $data['domicile_address'],
            identity_address: (string) $data['identity_address'],
            campus_id: (string) $data['campus_id'],
            education_level_id: (string) $data['education_level_id'],
            study_program_id: (string) $data['study_program_id'],
            major_id: (string) $data['major_id'],
            email: (string) $data['email'],
            phone: (string) $data['phone'],
            nim: $data['nim'] ?? null,
            photo_path: $data['photo_path'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
            internal_notes: $data['internal_notes'] ?? null,
            user_id: isset($data['user_id']) ? (int) $data['user_id'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'full_name' => $this->full_name,
            'nim' => $this->nim,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date,
            'gender' => $this->gender,
            'domicile_address' => $this->domicile_address,
            'identity_address' => $this->identity_address,
            'campus_id' => $this->campus_id,
            'education_level_id' => $this->education_level_id,
            'study_program_id' => $this->study_program_id,
            'major_id' => $this->major_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'photo_path' => $this->photo_path,
            'is_active' => $this->is_active,
            'internal_notes' => $this->internal_notes,
            'user_id' => $this->user_id,
        ];
    }
}
