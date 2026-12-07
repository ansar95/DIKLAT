<?php

namespace App\Support\Enums;

/**
 * Aktivitas seminar magang (append-only, magang_seminar_histories).
 */
enum MagangSeminarEvent: string
{
    case OptionChosen = 'option_chosen';
    case Submitted = 'submitted';
    case Updated = 'updated';
    case Resubmitted = 'resubmitted';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ScheduleCreated = 'schedule_created';
    case SchedulePublished = 'schedule_published';
    case ScheduleUpdated = 'schedule_updated';
    case ScheduleCancelled = 'schedule_cancelled';
    case ScheduleCompleted = 'schedule_completed';
    case ParticipantAdded = 'participant_added';
    case ParticipantRemoved = 'participant_removed';
    case ParticipantRescheduled = 'participant_rescheduled';
    case AttendanceRecorded = 'attendance_recorded';
    case SeminarCompleted = 'seminar_completed';
    case SeminarAbsent = 'seminar_absent';

    public function label(): string
    {
        return match ($this) {
            self::OptionChosen => 'Pilihan seminar dicatat',
            self::Submitted => 'Pengajuan seminar dibuat',
            self::Updated => 'Pengajuan seminar diubah',
            self::Resubmitted => 'Pengajuan seminar diajukan ulang',
            self::RevisionRequested => 'Pengajuan seminar perlu revisi',
            self::Approved => 'Pengajuan seminar disetujui',
            self::Rejected => 'Pengajuan seminar ditolak',
            self::ScheduleCreated => 'Jadwal seminar dibuat',
            self::SchedulePublished => 'Jadwal seminar diterbitkan',
            self::ScheduleUpdated => 'Jadwal seminar diubah',
            self::ScheduleCancelled => 'Jadwal seminar dibatalkan',
            self::ScheduleCompleted => 'Jadwal seminar diselesaikan',
            self::ParticipantAdded => 'Peserta ditambahkan ke jadwal',
            self::ParticipantRemoved => 'Peserta dikeluarkan dari jadwal',
            self::ParticipantRescheduled => 'Peserta dijadwalkan ulang',
            self::AttendanceRecorded => 'Kehadiran dicatat',
            self::SeminarCompleted => 'Seminar diselesaikan',
            self::SeminarAbsent => 'Tidak hadir seminar',
        };
    }

    /**
     * Status titik pada x-ui.timeline.
     */
    public function timelineStatus(): string
    {
        return match ($this) {
            self::Approved, self::SchedulePublished, self::ScheduleCompleted, self::SeminarCompleted => 'completed',
            self::Rejected, self::ScheduleCancelled, self::ParticipantRemoved, self::SeminarAbsent, self::RevisionRequested => 'pending',
            default => 'current',
        };
    }
}
