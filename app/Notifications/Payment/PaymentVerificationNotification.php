<?php

namespace App\Notifications\Payment;

use App\Models\PaymentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PaymentVerificationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PaymentSubmission $submission,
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
        $submission = $this->submission->loadMissing(['invoice', 'application']);

        return [
            'type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
            'payment_submission_id' => $submission->id,
            'invoice_id' => $submission->invoice_id,
            'application_id' => $submission->application_id,
            'invoice_number' => $submission->invoice?->invoice_number,
            'status' => $submission->status?->value,
        ];
    }
}
