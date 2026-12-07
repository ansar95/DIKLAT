<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangVerifikasiHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangHistoryEvent;
use Illuminate\Support\Facades\Auth;

class MagangHistoryRecorder extends BaseService
{
    public function record(
        MagangPeserta $peserta,
        MagangHistoryEvent $event,
        ?string $subject = null,
        ?string $previousStatus = null,
        ?string $newStatus = null,
        ?string $notes = null,
        ?string $dokumenId = null,
        ?string $tagihanId = null,
    ): MagangVerifikasiHistory {
        return MagangVerifikasiHistory::query()->create([
            'peserta_id' => $peserta->id,
            'dokumen_id' => $dokumenId,
            'tagihan_id' => $tagihanId,
            'event' => $event->value,
            'subject' => $subject,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'notes' => filled($notes) ? $notes : null,
            'actor_id' => Auth::id(),
            'occurred_at' => now(),
        ]);
    }
}
