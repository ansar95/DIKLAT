<?php

namespace App\Support\Enums;

enum PaymentVerificationDecision: string
{
    case Approve = 'approve';
    case RequestReupload = 'request_reupload';
    case Reject = 'reject';

    public function label(): string
    {
        return match ($this) {
            self::Approve => 'Setujui Pembayaran',
            self::RequestReupload => 'Minta Upload Ulang',
            self::Reject => 'Tolak Pembayaran',
        };
    }

    public function requiresNote(): bool
    {
        return in_array($this, [
            self::RequestReupload,
            self::Reject,
        ], true);
    }
}
