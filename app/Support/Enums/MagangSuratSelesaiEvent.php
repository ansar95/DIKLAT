<?php

namespace App\Support\Enums;

/**
 * Jejak audit Surat Keterangan Selesai Magang (append-only, magang_surat_selesai_histories).
 */
enum MagangSuratSelesaiEvent: string
{
    case Created = 'created';
    case TemplateSelected = 'template_selected';
    case Previewed = 'previewed';
    case Issued = 'issued';
    case PdfGenerated = 'pdf_generated';
    case Downloaded = 'downloaded';
    case Printed = 'printed';
    case Emailed = 'emailed';
    case EmailFailed = 'email_failed';
    case Verified = 'verified';
    case Reissued = 'reissued';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Draft surat dibuat',
            self::TemplateSelected => 'Template & penandatangan dipilih',
            self::Previewed => 'Preview surat dibuka',
            self::Issued => 'Surat diterbitkan',
            self::PdfGenerated => 'PDF surat dibuat',
            self::Downloaded => 'PDF surat diunduh',
            self::Printed => 'Surat dicetak',
            self::Emailed => 'Surat dikirim melalui email',
            self::EmailFailed => 'Pengiriman email gagal',
            self::Verified => 'Surat diverifikasi publik',
            self::Reissued => 'Surat diterbitkan ulang',
            self::Cancelled => 'Surat dibatalkan',
        };
    }

    /**
     * Status titik pada x-ui.timeline.
     */
    public function timelineStatus(): string
    {
        return match ($this) {
            self::Issued, self::PdfGenerated, self::Emailed, self::Reissued => 'completed',
            self::Cancelled, self::EmailFailed => 'pending',
            default => 'current',
        };
    }
}
