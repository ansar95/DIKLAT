<?php

namespace App\Services\Master;

use App\Repositories\Master\MonitoringAspectRepository;
use App\Services\Concerns\MasterService;
use App\Support\Enums\MonitoringAssessmentType;

/**
 * Lembar pemantauan menyimpan snapshot aspek, sehingga perubahan/penghapusan di sini hanya berlaku untuk lembar baru.
 */
class MonitoringAspectService extends MasterService
{
    public function __construct(
        MonitoringAspectRepository $repository,
    ) {
        parent::__construct($repository);
    }

    protected function prepare(array $data, ?string $id = null): array
    {
        $type = MonitoringAssessmentType::tryFrom((string) ($data['assessment_type'] ?? ''));

        $data['code'] = strtoupper(trim((string) ($data['code'] ?? '')));
        $data['options'] = $type === MonitoringAssessmentType::Choice
            ? array_values(array_map('trim', $data['options'] ?? []))
            : null;

        if ($type !== MonitoringAssessmentType::Numeric) {
            $data['min_score'] = null;
            $data['max_score'] = null;
        }

        if (array_key_exists('description', $data) && blank($data['description'])) {
            $data['description'] = null;
        }

        return $data;
    }
}
