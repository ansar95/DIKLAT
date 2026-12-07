<?php

namespace App\Listeners\Completion;

use App\Events\Completion\CompletionApproved;
use App\Events\Completion\CompletionRejected;
use App\Events\Completion\CompletionRevisionRequested;
use App\Events\Completion\CompletionSubmitted;
use App\Models\User;
use App\Notifications\Completion\ActivityCompletionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class NotifyCompletionStatusChanged implements ShouldQueue
{
    public function handle(CompletionSubmitted|CompletionRevisionRequested|CompletionApproved|CompletionRejected $event): void
    {
        $completion = $event->completion->loadMissing('application.applicant.user');
        $application = $completion->application;

        if (! $application) {
            return;
        }

        $number = $application->displayNumber();
        $activity = $application->activityTypeLabel();

        [$type, $title, $staffMessage, $applicantMessage] = match (true) {
            $event instanceof CompletionSubmitted => [
                'completion_submitted',
                'Konfirmasi selesai kegiatan dikirim',
                'Pemohon mengirim konfirmasi selesai '.$activity.' untuk permohonan '.$number.'.',
                'Konfirmasi selesai kegiatan untuk permohonan '.$number.' telah dikirim dan menunggu verifikasi.',
            ],
            $event instanceof CompletionRevisionRequested => [
                'completion_revision',
                'Konfirmasi selesai perlu revisi',
                'Konfirmasi selesai kegiatan permohonan '.$number.' dikembalikan untuk revisi.',
                'Konfirmasi selesai kegiatan permohonan '.$number.' memerlukan perbaikan. Silakan periksa catatan verifikator.',
            ],
            $event instanceof CompletionApproved => [
                'completion_approved',
                'Penyelesaian kegiatan disetujui',
                'Penyelesaian kegiatan permohonan '.$number.' disetujui dan Surat Keterangan Selesai diterbitkan.',
                'Penyelesaian kegiatan permohonan '.$number.' disetujui. Surat Keterangan Selesai telah diterbitkan.',
            ],
            default => [
                'completion_rejected',
                'Penyelesaian kegiatan ditolak',
                'Konfirmasi selesai kegiatan permohonan '.$number.' ditolak.',
                'Konfirmasi selesai kegiatan permohonan '.$number.' ditolak. Silakan periksa catatan verifikator.',
            ],
        };

        $applicantUser = $application->applicant?->user;

        $this->staffRecipients()
            ->reject(fn (User $user) => $applicantUser && $user->is($applicantUser))
            ->each(fn (User $user) => $user->notify(
                new ActivityCompletionNotification($completion, $type, $title, $staffMessage)
            ));

        $applicantUser?->notify(
            new ActivityCompletionNotification($completion, $type, $title, $applicantMessage)
        );
    }

    /**
     * @return Collection<int, User>
     */
    protected function staffRecipients(): Collection
    {
        $hasPermission = fn (Builder $query) => $query->where('name', 'completion.view');

        return User::query()
            ->where(function (Builder $query) use ($hasPermission): void {
                $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Super Admin'))
                    ->orWhereHas('roles.permissions', $hasPermission)
                    ->orWhereHas('permissions', $hasPermission);
            })
            ->limit(100)
            ->get();
    }
}
