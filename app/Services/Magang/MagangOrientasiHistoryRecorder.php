<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangOrientasi;
use App\Models\Magang\MagangOrientasiHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangOrientasiEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class MagangOrientasiHistoryRecorder extends BaseService
{
    /**
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public function record(
        MagangOrientasi $orientasi,
        MagangOrientasiEvent $event,
        ?string $subject = null,
        ?string $notes = null,
        ?string $pesertaId = null,
        ?array $changes = null,
    ): MagangOrientasiHistory {
        return MagangOrientasiHistory::query()->create([
            'orientasi_id' => $orientasi->id,
            'peserta_id' => $pesertaId,
            'event' => $event->value,
            'subject' => $subject,
            'notes' => filled($notes) ? $notes : null,
            'changes' => $changes ?: null,
            'actor_id' => Auth::id(),
            'occurred_at' => Carbon::now(),
        ]);
    }
}
