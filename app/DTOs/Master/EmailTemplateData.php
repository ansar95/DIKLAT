<?php

namespace App\DTOs\Master;

use App\DTOs\Concerns\BaseDto;

class EmailTemplateData extends BaseDto
{
    public function __construct(
        public string $name,
        public string $code,
        public string $subject,
        public string $body,
        public bool $is_active,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            name: $data['name'] ?? '',
            code: $data['code'] ?? '',
            subject: $data['subject'] ?? '',
            body: $data['body'] ?? '',
            is_active: $data['is_active'] ?? true,
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'subject' => $this->subject,
            'body' => $this->body,
            'is_active' => $this->is_active,
        ];
    }
}
