<?php

namespace App\Notifications\Completion;

use App\Models\ActivityCompletion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ActivityCompletionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ActivityCompletion $completion,
        public string $eventType,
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
        $application = $this->completion->application;

        return [
            'type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
            'application_id' => $application?->id,
            'registration_number' => $application?->registration_number,
            'status' => $application?->status?->value,
            'activity_completion_id' => $this->completion->id,
            'completion_status' => $this->completion->status?->value,
        ];
    }
}
