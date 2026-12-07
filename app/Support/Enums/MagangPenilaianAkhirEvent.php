<?php

namespace App\Support\Enums;

/**
 * Aktivitas penilaian akhir magang (append-only, magang_penilaian_akhir_histories).
 */
enum MagangPenilaianAkhirEvent: string
{
    case Created = 'created';
    case DraftSaved = 'draft_saved';
    case Finalized = 'finalized';
    case RevisionOpened = 'revision_opened';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Penilaian akhir dibuat',
            self::DraftSaved => 'Draft penilaian disimpan',
            self::Finalized => 'Penilaian akhir difinalisasi',
            self::RevisionOpened => 'Revisi penilaian dibuka',
        };
    }

    public function timelineStatus(): string
    {
        return match ($this) {
            self::Finalized => 'completed',
            self::DraftSaved, self::RevisionOpened => 'current',
            default => 'default',
        };
    }
}
