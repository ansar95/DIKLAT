<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPemantauanHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangPemantauanEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class MagangPemantauanHistoryRecorder extends BaseService
{
    /**
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public function record(
        string $lembarId,
        MagangPemantauanEvent $event,
        ?string $entryId = null,
        ?string $subject = null,
        ?string $notes = null,
        ?array $changes = null,
    ): MagangPemantauanHistory {
        return MagangPemantauanHistory::query()->create([
            'lembar_id' => $lembarId,
            'entry_id' => $entryId,
            'event' => $event->value,
            'subject' => $subject,
            'notes' => filled($notes) ? $notes : null,
            'changes' => $changes ?: null,
            'actor_id' => Auth::id(),
            'occurred_at' => Carbon::now(),
        ]);
    }
}
