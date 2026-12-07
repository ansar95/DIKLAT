<?php

namespace App\Support\Enums;

/**
 * Aktivitas jadwal orientasi magang (append-only, magang_orientasi_histories).
 */
enum MagangOrientasiEvent: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Scheduled = 'scheduled';
    case ParticipantAdded = 'participant_added';
    case ParticipantRemoved = 'participant_removed';
    case ParticipantRescheduled = 'participant_rescheduled';
    case AttendanceRecorded = 'attendance_recorded';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Jadwal orientasi dibuat',
            self::Updated => 'Jadwal orientasi diubah',
            self::Scheduled => 'Jadwal orientasi diterbitkan',
            self::ParticipantAdded => 'Peserta ditambahkan',
            self::ParticipantRemoved => 'Peserta dikeluarkan',
            self::ParticipantRescheduled => 'Peserta dijadwalkan ulang',
            self::AttendanceRecorded => 'Kehadiran dicatat',
            self::Completed => 'Orientasi diselesaikan',
            self::Cancelled => 'Jadwal orientasi dibatalkan',
        };
    }

    /**
     * Status titik pada x-ui.timeline.
     */
    public function timelineStatus(): string
    {
        return match ($this) {
            self::Completed, self::Scheduled => 'completed',
            self::Cancelled, self::ParticipantRemoved => 'pending',
            default => 'current',
        };
    }
}
