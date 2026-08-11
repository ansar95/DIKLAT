<?php

namespace App\Notifications\Application;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ApplicationUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Application $application,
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
            'type' => 'application_updated',
            'title' => 'Pengajuan diperbarui',
            'message' => 'Data pengajuan "'.$this->application->title.'" telah diperbarui.',
            'application_id' => $this->application->id,
            'registration_number' => $this->application->registration_number,
        ];
    }
}
