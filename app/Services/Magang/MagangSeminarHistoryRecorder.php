<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangSeminarHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangSeminarEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class MagangSeminarHistoryRecorder extends BaseService
{
    /**
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public function record(
        MagangSeminarEvent $event,
        ?string $pesertaId = null,
        ?string $pengajuanId = null,
        ?string $jadwalId = null,
        ?string $subject = null,
        ?string $notes = null,
        ?array $changes = null,
    ): MagangSeminarHistory {
        return MagangSeminarHistory::query()->create([
            'peserta_id' => $pesertaId,
            'pengajuan_id' => $pengajuanId,
            'jadwal_id' => $jadwalId,
            'event' => $event->value,
            'subject' => $subject,
            'notes' => filled($notes) ? $notes : null,
            'changes' => $changes ?: null,
            'actor_id' => Auth::id(),
            'occurred_at' => Carbon::now(),
        ]);
    }
}
