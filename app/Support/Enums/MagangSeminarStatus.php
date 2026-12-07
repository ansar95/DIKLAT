<?php

namespace App\Support\Enums;

/**
 * Status seminar peserta magang (opsional) pada pengajuan yang berlaku.
 *
 * Alur Ya: Diajukan → (Perlu Revisi → Diajukan) → Disetujui → Terjadwal → Selesai / Tidak Hadir.
 * Alur Tidak: Tidak Mengikuti. Pengajuan juga dapat Ditolak.
 */
enum MagangSeminarStatus: string
{
    case NotParticipating = 'not_participating';
    case Submitted = 'submitted';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Absent = 'absent';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::NotParticipating => 'Tidak Mengikuti',
            self::Submitted => 'Diajukan',
            self::RevisionRequired => 'Perlu Revisi',
            self::Approved => 'Disetujui',
            self::Scheduled => 'Terjadwal',
            self::Completed => 'Selesai',
            self::Absent => 'Tidak Hadir',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotParticipating => 'gray',
            self::Submitted => 'info',
            self::RevisionRequired => 'warning',
            self::Approved => 'primary',
            self::Scheduled => 'info',
            self::Completed => 'success',
            self::Absent => 'danger',
            self::Rejected => 'danger',
        };
    }

    /**
     * Judul/catatan pengajuan masih dapat diubah (belum diverifikasi).
     */
    public function isEditable(): bool
    {
        return in_array($this, [self::Submitted, self::RevisionRequired], true);
    }

    /**
     * Pengajuan disetujui yang boleh dimasukkan ke jadwal (termasuk jadwal ulang setelah tidak hadir).
     */
    public function isSchedulable(): bool
    {
        return in_array($this, [self::Approved, self::Absent], true);
    }

    /**
     * Tahap seminar tuntas untuk syarat Surat Keterangan Selesai.
     */
    public function isFinishedForCompletion(): bool
    {
        return in_array($this, [self::NotParticipating, self::Completed], true);
    }

    /**
     * @return list<string>
     */
    public static function participatingValues(): array
    {
        return array_values(array_map(fn (self $status) => $status->value, array_filter(self::cases(), fn (self $status) => $status !== self::NotParticipating)));
    }
}
