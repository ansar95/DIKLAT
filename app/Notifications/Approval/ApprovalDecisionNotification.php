<?php

namespace App\Notifications\Approval;

use App\Models\Application;
use App\Models\ApplicationApproval;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ApprovalDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Application $application,
        public ApplicationApproval $approval,
        public string $title,
        public string $message,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'approval_decision',
            'title' => $this->title,
            'message' => $this->message,
            'application_id' => $this->application->id,
            'approval_id' => $this->approval->id,
            'decision' => $this->approval->decision?->value,
            'registration_number' => $this->application->displayNumber(),
        ];
    }
}
