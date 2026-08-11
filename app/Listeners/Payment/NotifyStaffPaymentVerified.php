<?php

namespace App\Listeners\Payment;

use App\Events\Payment\PaymentApproved;
use App\Events\Payment\PaymentRejected;
use App\Events\Payment\PaymentReuploadRequested;
use App\Models\User;
use App\Notifications\Payment\PaymentVerificationNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffPaymentVerified implements ShouldQueue
{
    public function handle(PaymentApproved|PaymentReuploadRequested|PaymentRejected $event): void
    {
        $submission = $event->submission->loadMissing(['invoice', 'application']);
        $invoiceNumber = $submission->invoice?->invoice_number ?? '-';

        [$type, $title, $message] = match (true) {
            $event instanceof PaymentApproved => [
                'payment_approved',
                'Pembayaran disetujui',
                'Invoice '.$invoiceNumber.' dinyatakan lunas dan masuk tahap persetujuan.',
            ],
            $event instanceof PaymentReuploadRequested => [
                'payment_reupload_requested',
                'Upload ulang diminta',
                'Invoice '.$invoiceNumber.' memerlukan upload ulang bukti pembayaran.',
            ],
            default => [
                'payment_rejected',
                'Pembayaran ditolak',
                'Invoice '.$invoiceNumber.' ditolak pada verifikasi pembayaran.',
            ],
        };

        User::query()
            ->limit(50)
            ->get()
            ->each(fn (User $user) => $user->notify(
                new PaymentVerificationNotification($submission, $type, $title, $message)
            ));
    }
}
