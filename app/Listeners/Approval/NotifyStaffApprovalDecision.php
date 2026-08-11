<?php

namespace App\Listeners\Approval;

use App\Events\Approval\ApplicationApprovalRejected;
use App\Events\Approval\ApplicationApproved;
use App\Events\Approval\ApplicationReturnedToStage;
use App\Models\User;
use App\Notifications\Approval\ApprovalDecisionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffApprovalDecision implements ShouldQueue
{
    public function handle(ApplicationApproved|ApplicationApprovalRejected|ApplicationReturnedToStage $event): void
    {
        $application = $event->application;
        $approval = $event->approval;
        $number = $application->displayNumber();

        [$title, $message] = match (true) {
            $event instanceof ApplicationApproved => [
                'Permohonan disetujui',
                'Permohonan '.$number.' disetujui dan surat izin diterbitkan.',
            ],
            $event instanceof ApplicationApprovalRejected => [
                'Permohonan ditolak',
                'Permohonan '.$number.' ditolak pada tahap persetujuan.',
            ],
            default => [
                'Permohonan dikembalikan',
                'Permohonan '.$number.' dikembalikan: '.($approval->decision?->label() ?? '-'),
            ],
        };

        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(
                new ApprovalDecisionNotification($application, $approval, $title, $message)
            ));
    }
}
