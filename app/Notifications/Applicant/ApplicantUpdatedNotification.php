<?php

namespace App\Notifications\Applicant;

use App\Models\Applicant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ApplicantUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Applicant $applicant,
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
            'type' => 'applicant_updated',
            'title' => 'Data pemohon diperbarui',
            'message' => 'Data '.$this->applicant->full_name.' telah diperbarui.',
            'applicant_id' => $this->applicant->id,
            'applicant_name' => $this->applicant->full_name,
        ];
    }
}
