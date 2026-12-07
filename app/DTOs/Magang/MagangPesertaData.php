<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;

class MagangPesertaData extends BaseDto
{
    public function __construct(
        public readonly ?string $id,
        public readonly string $full_name,
        public readonly ?string $nim,
        public readonly ?string $birth_place,
        public readonly ?string $birth_date,
        public readonly string $gender,
        public readonly ?string $address,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly string $education_level_id,
        public readonly string $study_program_id,
        public readonly ?string $major_id,
    ) {}

    public static function fromArray(array $data): static
    {
        $optional = fn (string $key): ?string => filled($data[$key] ?? null) ? trim((string) $data[$key]) : null;

        return new static(
            id: $optional('id'),
            full_name: trim((string) ($data['full_name'] ?? '')),
            nim: $optional('nim'),
            birth_place: $optional('birth_place'),
            birth_date: $optional('birth_date'),
            gender: (string) ($data['gender'] ?? ''),
            address: $optional('address'),
            phone: $optional('phone'),
            email: $optional('email'),
            education_level_id: (string) ($data['education_level_id'] ?? ''),
            study_program_id: (string) ($data['study_program_id'] ?? ''),
            major_id: $optional('major_id'),
        );
    }

    /**
     * Atribut yang disimpan ke tabel magang_peserta (tanpa id).
     */
    public function toArray(): array
    {
        return [
            'full_name' => $this->full_name,
            'nim' => $this->nim,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date,
            'gender' => $this->gender,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'education_level_id' => $this->education_level_id,
            'study_program_id' => $this->study_program_id,
            'major_id' => $this->major_id,
        ];
    }
}
