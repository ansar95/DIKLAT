<?php

namespace App\Notifications\Applicant;

use App\Models\Applicant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ApplicantCreatedNotification extends Notification implements ShouldQueue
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
            'type' => 'applicant_created',
            'title' => 'Pemohon baru ditambahkan',
            'message' => $this->applicant->full_name.' telah terdaftar sebagai pemohon.',
            'applicant_id' => $this->applicant->id,
            'applicant_name' => $this->applicant->full_name,
        ];
    }
}
