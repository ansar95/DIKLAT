<?php

namespace App\Support\Enums;

enum PaymentSubmissionStatus: string
{
    case AwaitingVerification = 'awaiting_verification';
    case Approved = 'approved';
    case ReuploadRequired = 'reupload_required';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::Approved => 'Disetujui',
            self::ReuploadRequired => 'Perlu Upload Ulang',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingVerification => 'info',
            self::Approved => 'success',
            self::ReuploadRequired => 'warning',
            self::Rejected => 'danger',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [
            self::AwaitingVerification,
            self::ReuploadRequired,
        ], true);
    }

    public function requiresNote(): bool
    {
        return in_array($this, [
            self::ReuploadRequired,
            self::Rejected,
        ], true);
    }

    /**
     * @return list<self>
     */
    public static function verificationMenuStatuses(): array
    {
        return [
            self::AwaitingVerification,
            self::Approved,
            self::ReuploadRequired,
            self::Rejected,
        ];
    }
}
