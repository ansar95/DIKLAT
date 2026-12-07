<?php

namespace App\Support\Enums;

/**
 * Status pembayaran tagihan magang. Terpisah dari status pendaftaran peserta.
 *
 * Alur: Belum Dibayar → Menunggu Verifikasi → Lunas
 *       Menunggu Verifikasi → Perlu Perbaikan → Menunggu Verifikasi
 *       Menunggu Verifikasi → Ditolak
 * Dibatalkan hanya untuk tagihan yang diganti sebelum lunas.
 */
enum MagangTagihanStatus: string
{
    case Unpaid = 'unpaid';
    case AwaitingVerification = 'awaiting_verification';
    case RevisionRequired = 'revision_required';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Dibayar',
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::RevisionRequired => 'Perlu Perbaikan',
            self::Paid => 'Lunas',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'gray',
            self::AwaitingVerification => 'info',
            self::RevisionRequired => 'warning',
            self::Paid => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Unpaid => 'heroicon-o-banknotes',
            self::AwaitingVerification => 'heroicon-o-clock',
            self::RevisionRequired => 'heroicon-o-arrow-path',
            self::Paid => 'heroicon-o-check-badge',
            self::Rejected => 'heroicon-o-x-circle',
            self::Cancelled => 'heroicon-o-no-symbol',
        };
    }

    /**
     * Tone untuk x-ui.statistic-card.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Unpaid, self::Cancelled => 'primary',
            self::AwaitingVerification => 'secondary',
            self::RevisionRequired => 'warning',
            self::Paid => 'success',
            self::Rejected => 'danger',
        };
    }

    /**
     * Pemilik tagihan boleh mengunggah bukti pembayaran (baru atau perbaikan).
     */
    public function allowsUpload(): bool
    {
        return in_array($this, [self::Unpaid, self::RevisionRequired, self::Rejected], true);
    }

    /**
     * Tagihan boleh dibatalkan dan diterbitkan ulang (belum ada pembayaran yang sedang/sudah diverifikasi).
     */
    public function isCancellable(): bool
    {
        return in_array($this, [self::Unpaid, self::RevisionRequired, self::Rejected], true);
    }

    /**
     * Status yang ditampilkan pada halaman verifikasi pembayaran.
     *
     * @return list<self>
     */
    public static function paymentStatuses(): array
    {
        return [self::AwaitingVerification, self::RevisionRequired, self::Paid, self::Rejected, self::Unpaid];
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_values(array_map(
            fn (self $case) => $case->value,
            array_filter(self::cases(), fn (self $case) => $case !== self::Cancelled),
        ));
    }
}
