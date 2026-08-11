<?php

namespace App\Services\Applicant;

use App\Models\Applicant;
use App\Models\ApplicantActivity;
use App\Support\Enums\ApplicantActivityType;
use App\Services\Concerns\BaseService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ApplicantAuditService extends BaseService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        Applicant $applicant,
        ApplicantActivityType $type,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): ApplicantActivity {
        return ApplicantActivity::query()->create([
            'applicant_id' => $applicant->id,
            'type' => $type,
            'title' => $type->label(),
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'performed_by' => Auth::id(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'occurred_at' => now(),
        ]);
    }
}
