<?php

namespace App\Support\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case AwaitingPaymentVerification = 'awaiting_payment_verification';
    case Paid = 'paid';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Dibayar',
            self::AwaitingPaymentVerification => 'Menunggu Verifikasi Pembayaran',
            self::Paid => 'Lunas',
            self::Expired => 'Kadaluarsa',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::AwaitingPaymentVerification => 'info',
            self::Paid => 'success',
            self::Expired => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function allowsProofEdit(): bool
    {
        return in_array($this, [
            self::Unpaid,
            self::AwaitingPaymentVerification,
        ], true);
    }
}
