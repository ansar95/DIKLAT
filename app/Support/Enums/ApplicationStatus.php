<?php

namespace App\Support\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case AwaitingVerification = 'awaiting_verification';
    case RevisionRequired = 'revision_required';
    case AwaitingTariff = 'awaiting_tariff';
    case AwaitingPayment = 'awaiting_payment';
    case AwaitingPaymentVerification = 'awaiting_payment_verification';
    case PaymentReuploadRequired = 'payment_reupload_required';
    case AwaitingApproval = 'awaiting_approval';
    case AwaitingCompletionConfirmation = 'awaiting_completion_confirmation';
    case AwaitingCompletionVerification = 'awaiting_completion_verification';
    case CompletionRevisionRequired = 'completion_revision_required';
    case CompletionRejected = 'completion_rejected';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::RevisionRequired => 'Perlu Revisi',
            self::AwaitingTariff => 'Menunggu Penetapan Tarif',
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::AwaitingPaymentVerification => 'Menunggu Verifikasi Pembayaran',
            self::PaymentReuploadRequired => 'Perlu Upload Ulang Bukti Pembayaran',
            self::AwaitingApproval => 'Menunggu Persetujuan',
            self::AwaitingCompletionConfirmation => 'Menunggu Konfirmasi Selesai',
            self::AwaitingCompletionVerification => 'Menunggu Verifikasi Penyelesaian',
            self::CompletionRevisionRequired => 'Perlu Revisi Penyelesaian',
            self::CompletionRejected => 'Penyelesaian Ditolak',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::AwaitingVerification => 'warning',
            self::RevisionRequired => 'warning',
            self::AwaitingTariff => 'info',
            self::AwaitingPayment => 'info',
            self::AwaitingPaymentVerification => 'primary',
            self::PaymentReuploadRequired => 'warning',
            self::AwaitingApproval => 'primary',
            self::AwaitingCompletionConfirmation => 'info',
            self::AwaitingCompletionVerification => 'primary',
            self::CompletionRevisionRequired => 'warning',
            self::CompletionRejected => 'danger',
            self::Completed => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Status setelah surat izin terbit (tahap penyelesaian kegiatan).
     */
    public function isPermitIssued(): bool
    {
        return in_array($this, self::permitIssuedStatuses(), true);
    }

    public function isAwaitingCompletionInput(): bool
    {
        return in_array($this, [
            self::AwaitingCompletionConfirmation,
            self::CompletionRevisionRequired,
        ], true);
    }

    /**
     * @return list<self>
     */
    public static function permitIssuedStatuses(): array
    {
        return [
            self::AwaitingCompletionConfirmation,
            self::AwaitingCompletionVerification,
            self::CompletionRevisionRequired,
            self::CompletionRejected,
            self::Completed,
        ];
    }

    /**
     * @return list<self>
     */
    public static function completionMenuStatuses(): array
    {
        return self::permitIssuedStatuses();
    }

    public function isInVerificationQueue(): bool
    {
        return in_array($this, [
            self::AwaitingVerification,
            self::RevisionRequired,
            self::AwaitingTariff,
            self::Rejected,
        ], true);
    }

    /**
     * @return list<self>
     */
    public static function menuStatuses(): array
    {
        return [
            self::Draft,
            self::AwaitingVerification,
            self::RevisionRequired,
            self::AwaitingTariff,
            self::AwaitingPayment,
            self::AwaitingPaymentVerification,
            self::PaymentReuploadRequired,
            self::AwaitingApproval,
            self::AwaitingCompletionConfirmation,
            self::AwaitingCompletionVerification,
            self::CompletionRevisionRequired,
            self::CompletionRejected,
            self::Completed,
            self::Rejected,
        ];
    }

    /**
     * @return list<self>
     */
    public static function verificationMenuStatuses(): array
    {
        return [
            self::AwaitingVerification,
            self::RevisionRequired,
            self::AwaitingTariff,
            self::Rejected,
        ];
    }

    /**
     * @return list<self>
     */
    public static function tariffMenuStatuses(): array
    {
        return [
            self::AwaitingTariff,
            self::AwaitingPayment,
            self::AwaitingPaymentVerification,
            self::PaymentReuploadRequired,
        ];
    }

    /**
     * @return list<self>
     */
    public static function paymentVerificationMenuStatuses(): array
    {
        return [
            self::AwaitingPaymentVerification,
            self::PaymentReuploadRequired,
            self::AwaitingApproval,
            self::Rejected,
        ];
    }

    /**
     * @return list<self>
     */
    public static function approvalMenuStatuses(): array
    {
        return [
            self::AwaitingApproval,
            self::AwaitingCompletionConfirmation,
            self::AwaitingCompletionVerification,
            self::CompletionRevisionRequired,
            self::CompletionRejected,
            self::Completed,
            self::Rejected,
            self::AwaitingVerification,
            self::AwaitingTariff,
            self::AwaitingPaymentVerification,
        ];
    }
}
