<?php

namespace App\DTOs\Magang;

use App\DTOs\Concerns\BaseDto;
use App\Support\Enums\MagangAssessmentMethod;

class MagangPenilaianAkhirData extends BaseDto
{
    public function __construct(
        public MagangAssessmentMethod $method,
        public ?string $finalScore = null,
        public ?string $predikatId = null,
        public ?string $finalNotes = null,
        public ?string $followUpSummary = null,
    ) {}

    public static function fromArray(array $data): static
    {
        $clean = fn ($value) => filled($value) ? trim((string) $value) : null;

        return new self(
            method: MagangAssessmentMethod::tryFrom((string) ($data['method'] ?? '')) ?? MagangAssessmentMethod::default(),
            finalScore: $clean($data['final_score'] ?? null),
            predikatId: $clean($data['predikat_id'] ?? null),
            finalNotes: $clean($data['final_notes'] ?? null),
            followUpSummary: $clean($data['follow_up_summary'] ?? null),
        );
    }

    public function toArray(): array
    {
        return [
            'method' => $this->method->value,
            'final_score' => $this->finalScore,
            'predikat_id' => $this->predikatId,
            'final_notes' => $this->finalNotes,
            'follow_up_summary' => $this->followUpSummary,
        ];
    }
}
