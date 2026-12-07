<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangSuratSelesaiHistory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangSuratSelesaiEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MagangSuratSelesaiHistoryRecorder extends BaseService
{
    /**
     * @param  array<string, mixed>|null  $changes
     */
    public function record(
        MagangSuratSelesaiEvent $event,
        ?string $pesertaId,
        ?string $suratId = null,
        ?string $subject = null,
        ?string $notes = null,
        ?array $changes = null,
    ): MagangSuratSelesaiHistory {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return MagangSuratSelesaiHistory::query()->create([
            'surat_id' => $suratId,
            'peserta_id' => $pesertaId,
            'event' => $event->value,
            'subject' => $subject,
            'notes' => filled($notes) ? $notes : null,
            'changes' => $changes ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'actor_id' => Auth::id(),
            'occurred_at' => Carbon::now(),
        ]);
    }
}
