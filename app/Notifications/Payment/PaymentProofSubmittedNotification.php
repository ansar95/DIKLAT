<?php

namespace App\Notifications\Payment;

use App\Models\PaymentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PaymentProofSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PaymentSubmission $submission,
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
            'type' => 'payment_proof_submitted',
            'title' => 'Bukti pembayaran diterima',
            'message' => 'Bukti pembayaran untuk invoice '
                .($submission->invoice?->invoice_number ?? '-')
                .' telah diunggah dan menunggu verifikasi.',
            'payment_submission_id' => $submission->id,
            'invoice_id' => $submission->invoice_id,
            'application_id' => $submission->application_id,
            'transfer_amount' => $submission->transfer_amount,
        ];
    }
}
