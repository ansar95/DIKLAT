<?php

namespace App\Support\Enums;

enum ApprovalDecision: string
{
    case Approve = 'approve';
    case Reject = 'reject';
    case ReturnVerification = 'return_verification';
    case ReturnTariff = 'return_tariff';
    case ReturnPayment = 'return_payment';

    public function label(): string
    {
        return match ($this) {
            self::Approve => 'Disetujui',
            self::Reject => 'Ditolak',
            self::ReturnVerification => 'Dikembalikan ke Verifikasi Berkas',
            self::ReturnTariff => 'Dikembalikan ke Penetapan Tarif',
            self::ReturnPayment => 'Dikembalikan ke Verifikasi Pembayaran',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Approve => 'success',
            self::Reject => 'danger',
            self::ReturnVerification,
            self::ReturnTariff,
            self::ReturnPayment => 'warning',
        };
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::Approve => 'Setujui',
            self::Reject => 'Tolak',
            self::ReturnVerification => 'Kembalikan ke Verifikasi Berkas',
            self::ReturnTariff => 'Kembalikan ke Penetapan Tarif',
            self::ReturnPayment => 'Kembalikan ke Verifikasi Pembayaran',
        };
    }

    public function requiresNote(): bool
    {
        return $this !== self::Approve;
    }

    public function resultingApplicationStatus(): ApplicationStatus
    {
        return match ($this) {
            self::Approve => ApplicationStatus::AwaitingCompletionConfirmation,
            self::Reject => ApplicationStatus::Rejected,
            self::ReturnVerification => ApplicationStatus::AwaitingVerification,
            self::ReturnTariff => ApplicationStatus::AwaitingTariff,
            self::ReturnPayment => ApplicationStatus::AwaitingPaymentVerification,
        };
    }
}
