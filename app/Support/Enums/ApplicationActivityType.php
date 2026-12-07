<?php

namespace App\Support\Enums;

enum ApplicationActivityType: string
{
    case Created = 'created';
    case DraftSaved = 'draft_saved';
    case DraftUpdated = 'draft_updated';
    case Submitted = 'submitted';
    case DocumentUploaded = 'document_uploaded';
    case DocumentReplaced = 'document_replaced';
    case Deleted = 'deleted';
    case Updated = 'updated';
    case VerificationStarted = 'verification_started';
    case DocumentApproved = 'document_approved';
    case DocumentRevisionRequested = 'document_revision_requested';
    case DocumentRejected = 'document_rejected';
    case VerificationNoteAdded = 'verification_note_added';
    case StatusChanged = 'status_changed';
    case VerificationApproved = 'verification_approved';
    case RevisionRequested = 'revision_requested';
    case ApplicationRejected = 'application_rejected';
    case TariffSet = 'tariff_set';
    case TariffAmountAdjusted = 'tariff_amount_adjusted';
    case BankAccountSelected = 'bank_account_selected';
    case InvoiceCreated = 'invoice_created';
    case InvoiceEmailSent = 'invoice_email_sent';
    case PaymentProofUploaded = 'payment_proof_uploaded';
    case PaymentProofReplaced = 'payment_proof_replaced';
    case PaymentProofDeleted = 'payment_proof_deleted';
    case PaymentConfirmationUpdated = 'payment_confirmation_updated';
    case PaymentVerified = 'payment_verified';
    case PaymentApproved = 'payment_approved';
    case PaymentReuploadRequested = 'payment_reupload_requested';
    case PaymentRejected = 'payment_rejected';
    case PaymentVerificationNoteAdded = 'payment_verification_note_added';
    case ApplicationApproved = 'application_approved';
    case ApplicationReturned = 'application_returned';
    case LetterIssued = 'letter_issued';
    case LetterDownloaded = 'letter_downloaded';
    case LetterEmailed = 'letter_emailed';
    case LetterResent = 'letter_resent';
    case LetterRegenerated = 'letter_regenerated';
    case CompletionCreated = 'completion_created';
    case CompletionDraftSaved = 'completion_draft_saved';
    case CompletionSubmitted = 'completion_submitted';
    case CompletionResubmitted = 'completion_resubmitted';
    case CompletionDocumentUploaded = 'completion_document_uploaded';
    case CompletionDocumentApproved = 'completion_document_approved';
    case CompletionDocumentRevisionRequested = 'completion_document_revision';
    case CompletionDocumentRejected = 'completion_document_rejected';
    case CompletionRevisionRequested = 'completion_revision_requested';
    case CompletionApproved = 'completion_approved';
    case CompletionRejected = 'completion_rejected';
    case CompletionLetterIssued = 'completion_letter_issued';
    case CompletionLetterDownloaded = 'completion_letter_downloaded';
    case CompletionLetterEmailed = 'completion_letter_emailed';

    public function isCompletionActivity(): bool
    {
        return str_starts_with($this->value, 'completion_');
    }

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Pengajuan dibuat',
            self::DraftSaved => 'Draft disimpan',
            self::DraftUpdated => 'Draft diperbarui',
            self::Submitted => 'Pengajuan dikirim',
            self::DocumentUploaded => 'Dokumen diunggah',
            self::DocumentReplaced => 'Dokumen diganti',
            self::Deleted => 'Pengajuan dihapus',
            self::Updated => 'Data diperbarui',
            self::VerificationStarted => 'Verifikasi dimulai',
            self::DocumentApproved => 'Dokumen disetujui',
            self::DocumentRevisionRequested => 'Dokumen perlu direvisi',
            self::DocumentRejected => 'Dokumen ditolak',
            self::VerificationNoteAdded => 'Catatan verifikasi ditambahkan',
            self::StatusChanged => 'Status permohonan berubah',
            self::VerificationApproved => 'Verifikasi berkas disetujui',
            self::RevisionRequested => 'Permohonan perlu revisi',
            self::ApplicationRejected => 'Permohonan ditolak',
            self::TariffSet => 'Tarif ditetapkan',
            self::TariffAmountAdjusted => 'Nominal tarif diubah',
            self::BankAccountSelected => 'Rekening dipilih',
            self::InvoiceCreated => 'Invoice dibuat',
            self::InvoiceEmailSent => 'Email invoice dikirim',
            self::PaymentProofUploaded => 'Bukti pembayaran diunggah',
            self::PaymentProofReplaced => 'Bukti pembayaran diganti',
            self::PaymentProofDeleted => 'Bukti pembayaran dihapus',
            self::PaymentConfirmationUpdated => 'Data konfirmasi pembayaran diperbarui',
            self::PaymentVerified => 'Pembayaran diverifikasi',
            self::PaymentApproved => 'Pembayaran disetujui',
            self::PaymentReuploadRequested => 'Upload ulang bukti pembayaran diminta',
            self::PaymentRejected => 'Pembayaran ditolak',
            self::PaymentVerificationNoteAdded => 'Catatan verifikasi pembayaran ditambahkan',
            self::ApplicationApproved => 'Permohonan disetujui',
            self::ApplicationReturned => 'Permohonan dikembalikan ke tahap sebelumnya',
            self::LetterIssued => 'Surat izin diterbitkan',
            self::LetterDownloaded => 'Surat diunduh',
            self::LetterEmailed => 'Email surat dikirim',
            self::LetterResent => 'Surat dikirim ulang melalui email',
            self::LetterRegenerated => 'Surat izin digenerate ulang',
            self::CompletionCreated => 'Konfirmasi penyelesaian dibuat',
            self::CompletionDraftSaved => 'Draft konfirmasi penyelesaian disimpan',
            self::CompletionSubmitted => 'Konfirmasi penyelesaian dikirim',
            self::CompletionResubmitted => 'Revisi konfirmasi penyelesaian dikirim',
            self::CompletionDocumentUploaded => 'Dokumen pasca kegiatan diunggah',
            self::CompletionDocumentApproved => 'Dokumen pasca kegiatan disetujui',
            self::CompletionDocumentRevisionRequested => 'Dokumen pasca kegiatan perlu revisi',
            self::CompletionDocumentRejected => 'Dokumen pasca kegiatan ditolak',
            self::CompletionRevisionRequested => 'Revisi penyelesaian diminta',
            self::CompletionApproved => 'Penyelesaian kegiatan disetujui',
            self::CompletionRejected => 'Penyelesaian kegiatan ditolak',
            self::CompletionLetterIssued => 'Surat keterangan selesai diterbitkan',
            self::CompletionLetterDownloaded => 'Surat keterangan selesai diunduh',
            self::CompletionLetterEmailed => 'Email surat keterangan selesai dikirim',
        };
    }
}
