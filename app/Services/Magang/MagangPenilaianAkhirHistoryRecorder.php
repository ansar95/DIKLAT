<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPenilaianAkhir;
use App\Models\Magang\MagangPenilaianAkhirHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangPenilaianAkhirEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class MagangPenilaianAkhirHistoryRecorder extends BaseService
{
    /**
     * @param  array<string, array{from: mixed, to: mixed}>|null  $changes
     */
    public function record(
        MagangPenilaianAkhir $penilaian,
        MagangPenilaianAkhirEvent $event,
        ?string $subject = null,
        ?string $notes = null,
        ?array $changes = null,
    ): MagangPenilaianAkhirHistory {
        return MagangPenilaianAkhirHistory::query()->create([
            'penilaian_id' => $penilaian->id,
            'peserta_id' => $penilaian->peserta_id,
            'event' => $event->value,
            'subject' => $subject,
            'notes' => filled($notes) ? $notes : null,
            'changes' => $changes ?: null,
            'actor_id' => Auth::id(),
            'occurred_at' => Carbon::now(),
        ]);
    }
}
