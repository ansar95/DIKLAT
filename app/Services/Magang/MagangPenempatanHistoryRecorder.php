<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPenempatanHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangPenempatanEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class MagangPenempatanHistoryRecorder extends BaseService
{
    /**
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public function record(
        string $pesertaId,
        MagangPenempatanEvent $event,
        ?string $penempatanId = null,
        ?string $subject = null,
        ?string $notes = null,
        ?array $changes = null,
        ?string $batchId = null,
    ): MagangPenempatanHistory {
        return MagangPenempatanHistory::query()->create([
            'penempatan_id' => $penempatanId,
            'peserta_id' => $pesertaId,
            'event' => $event->value,
            'subject' => $subject,
            'notes' => filled($notes) ? $notes : null,
            'changes' => $changes ?: null,
            'batch_id' => $batchId,
            'actor_id' => Auth::id(),
            'occurred_at' => Carbon::now(),
        ]);
    }
}
