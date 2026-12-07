<?php

namespace App\Support\Enums;

enum MagangHistoryEvent: string
{
    case Created = 'created';
    case DocumentUploaded = 'document_uploaded';
    case DataUpdated = 'data_updated';
    case DataVerified = 'data_verified';
    case DocumentVerified = 'document_verified';
    case RevisionRequested = 'revision_requested';
    case Resubmitted = 'resubmitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case StatusChanged = 'status_changed';
    case TariffDetermined = 'tariff_determined';
    case InvoiceIssued = 'invoice_issued';
    case InvoiceCancelled = 'invoice_cancelled';
    case PaymentSubmitted = 'payment_submitted';
    case PaymentApproved = 'payment_approved';
    case PaymentRevisionRequested = 'payment_revision_requested';
    case PaymentRejected = 'payment_rejected';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Pendaftaran dibuat',
            self::DocumentUploaded => 'Dokumen diunggah',
            self::DataUpdated => 'Data peserta diperbarui',
            self::DataVerified => 'Verifikasi data peserta',
            self::DocumentVerified => 'Verifikasi dokumen',
            self::RevisionRequested => 'Perlu revisi',
            self::Resubmitted => 'Perbaikan dikirim',
            self::Approved => 'Lolos verifikasi',
            self::Rejected => 'Pendaftaran ditolak',
            self::StatusChanged => 'Status diperbarui',
            self::TariffDetermined => 'Tarif ditetapkan',
            self::InvoiceIssued => 'Invoice diterbitkan',
            self::InvoiceCancelled => 'Invoice dibatalkan',
            self::PaymentSubmitted => 'Bukti pembayaran diunggah',
            self::PaymentApproved => 'Pembayaran diverifikasi — Lunas',
            self::PaymentRevisionRequested => 'Bukti pembayaran perlu perbaikan',
            self::PaymentRejected => 'Pembayaran ditolak',
        };
    }

    /**
     * Penanda titik pada komponen x-ui.timeline.
     */
    public function timelineStatus(): string
    {
        return match ($this) {
            self::Approved, self::PaymentApproved => 'completed',
            self::RevisionRequested, self::Rejected, self::Resubmitted,
            self::PaymentRevisionRequested, self::PaymentRejected, self::PaymentSubmitted => 'current',
            default => 'default',
        };
    }

    public function isPayment(): bool
    {
        return in_array($this, self::paymentEvents(), true);
    }

    /**
     * @return list<self>
     */
    public static function paymentEvents(): array
    {
        return [
            self::TariffDetermined,
            self::InvoiceIssued,
            self::InvoiceCancelled,
            self::PaymentSubmitted,
            self::PaymentApproved,
            self::PaymentRevisionRequested,
            self::PaymentRejected,
        ];
    }
}
