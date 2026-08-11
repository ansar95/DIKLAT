<?php

namespace App\Services\Application;

use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Services\Concerns\BaseService;
use App\Support\Enums\ApplicationActivityType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ApplicationAuditService extends BaseService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        Application $application,
        ApplicationActivityType $type,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): ApplicationActivity {
        return ApplicationActivity::query()->create([
            'application_id' => $application->id,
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
