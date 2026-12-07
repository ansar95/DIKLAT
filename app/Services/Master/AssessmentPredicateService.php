<?php

namespace App\Services\Master;

use App\Models\Master\AssessmentPredicate;
use App\Repositories\Master\AssessmentPredicateRepository;
use App\Services\Concerns\MasterService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Penilaian akhir menyimpan kode & nama predikat saat disimpan, sehingga perubahan master tidak mengubah hasil final.
 */
class AssessmentPredicateService extends MasterService
{
    public function __construct(
        AssessmentPredicateRepository $repository,
    ) {
        parent::__construct($repository);
    }

    /**
     * @return Collection<int, AssessmentPredicate>
     */
    public function activeOptions(): Collection
    {
        return AssessmentPredicate::query()->active()->ordered()->get();
    }

    /**
     * Predikat otomatis hanya berlaku bila minimal satu predikat aktif memiliki rentang nilai.
     */
    public function hasConfiguredRanges(): bool
    {
        return AssessmentPredicate::query()->active()->withRange()->exists();
    }

    /**
     * Predikat aktif yang rentangnya mencakup nilai; null bila tidak ada.
     */
    public function resolveForScore(float $score): ?AssessmentPredicate
    {
        return AssessmentPredicate::query()
            ->active()
            ->withRange()
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->ordered()
            ->first();
    }

    protected function prepare(array $data, ?string $id = null): array
    {
        $data['code'] = strtoupper(trim((string) ($data['code'] ?? '')));

        foreach (['min_score', 'max_score'] as $field) {
            if (array_key_exists($field, $data) && ($data[$field] === '' || $data[$field] === null)) {
                $data[$field] = null;
            }
        }

        if (array_key_exists('description', $data) && blank($data['description'])) {
            $data['description'] = null;
        }

        $this->assertNoOverlap($data, $id);

        return $data;
    }

    /**
     * Rentang predikat aktif tidak boleh tumpang tindih agar predikat otomatis selalu tunggal.
     *
     * @param  array<string, mixed>  $data
     */
    protected function assertNoOverlap(array $data, ?string $id): void
    {
        $active = (bool) ($data['is_active'] ?? true);
        $min = $data['min_score'] ?? null;
        $max = $data['max_score'] ?? null;

        if (! $active || $min === null || $max === null) {
            return;
        }

        $conflict = AssessmentPredicate::query()
            ->active()
            ->withRange()
            ->when($id, fn ($query) => $query->whereKeyNot($id))
            ->where('min_score', '<=', (float) $max)
            ->where('max_score', '>=', (float) $min)
            ->ordered()
            ->first();

        if ($conflict) {
            throw ValidationException::withMessages([
                'min_score' => 'Rentang nilai bertumpang tindih dengan predikat '.$conflict->code.' ('.$conflict->rangeLabel().').',
            ]);
        }
    }

    public function toggleActive(string $id): AssessmentPredicate
    {
        /** @var AssessmentPredicate $record */
        $record = $this->find($id);

        if (! $record->is_active) {
            $this->assertNoOverlap(['is_active' => true, 'min_score' => $record->min_score, 'max_score' => $record->max_score], $id);
        }

        return parent::toggleActive($id);
    }
}
