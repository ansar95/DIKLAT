<?php

namespace App\Livewire\Magang\Concerns;

use App\Models\Magang\MagangVerifikasiHistory;
use Illuminate\Support\Collection;

trait BuildsMagangTimeline
{
    /**
     * @param  Collection<int, MagangVerifikasiHistory>  $histories
     * @return list<array{title: string, time: string, description: string, status: string}>
     */
    protected function timelineItems(Collection $histories, bool $showActor = true): array
    {
        return $histories
            ->map(function (MagangVerifikasiHistory $history) use ($showActor) {
                $status = $history->newStatusLabel();
                $description = collect([
                    $history->subject,
                    $status ? 'Status: '.$status : null,
                    $history->notes ? 'Catatan: '.str($history->notes)->squish()->limit(200) : null,
                    $showActor ? 'Oleh: '.($history->actor?->name ?? 'Sistem') : null,
                ])->filter()->implode(' · ');

                return [
                    'title' => $history->event->label(),
                    'time' => $history->occurred_at?->translatedFormat('d M Y H:i') ?? '',
                    'description' => $description,
                    'status' => $history->event->timelineStatus(),
                ];
            })
            ->values()
            ->all();
    }
}
