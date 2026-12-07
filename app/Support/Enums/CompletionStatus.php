<?php

namespace App\Support\Enums;

enum CompletionStatus: string
{
    case Draft = 'draft';
    case AwaitingVerification = 'awaiting_verification';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft Konfirmasi',
            self::AwaitingVerification => 'Menunggu Verifikasi Penyelesaian',
            self::RevisionRequired => 'Perlu Revisi',
            self::Approved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::AwaitingVerification => 'primary',
            self::RevisionRequired => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    public function applicationStatus(): ApplicationStatus
    {
        return match ($this) {
            self::Draft => ApplicationStatus::AwaitingCompletionConfirmation,
            self::AwaitingVerification => ApplicationStatus::AwaitingCompletionVerification,
            self::RevisionRequired => ApplicationStatus::CompletionRevisionRequired,
            self::Approved => ApplicationStatus::Completed,
            self::Rejected => ApplicationStatus::CompletionRejected,
        };
    }

    public function isEditableByApplicant(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequired], true);
    }
}
