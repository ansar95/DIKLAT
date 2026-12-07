<?php

namespace App\Livewire\Magang\Seminar;

use App\Actions\Magang\AddMagangSeminarPesertaAction;
use App\Actions\Magang\CancelMagangSeminarJadwalAction;
use App\Actions\Magang\CompleteMagangSeminarJadwalAction;
use App\Actions\Magang\RecordMagangSeminarKehadiranAction;
use App\Actions\Magang\RescheduleMagangSeminarPesertaAction;
use App\DTOs\Magang\MagangKehadiranData;
use App\Http\Requests\Magang\AddMagangSeminarPesertaRequest;
use App\Http\Requests\Magang\CancelMagangSeminarJadwalRequest;
use App\Http\Requests\Magang\RecordMagangKehadiranRequest;
use App\Http\Requests\Magang\RescheduleMagangSeminarPesertaRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSeminarHistory;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarJadwalPeserta;
use App\Services\Magang\MagangSeminarJadwalService;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangSeminarEvent;
use App\Support\Enums\MagangSeminarJadwalStatus;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail jadwal seminar: peserta, kehadiran, penyelesaian, pembatalan, dan penjadwalan ulang.
 */
#[Layout('components.layouts.app')]
#[Title('Detail Jadwal Seminar Magang')]
class JadwalShow extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Jadwal Seminar';

    public string $jadwalId;

    public bool $showAdd = false;

    public string $addSearch = '';

    public bool $addShowAll = false;

    /** @var list<string> */
    public array $selected = [];

    public bool $showAttendance = false;

    public ?string $attendanceRowId = null;

    public string $attendanceStatus = '';

    public string $attendedAt = '';

    public string $attendanceNotes = '';

    public bool $showRemove = false;

    public ?string $removeRowId = null;

    public string $removeReason = '';

    public bool $showReschedule = false;

    public ?string $rescheduleRowId = null;

    public string $targetJadwalId = '';

    public string $rescheduleReason = '';

    public bool $showPublish = false;

    public bool $showComplete = false;

    public bool $showCancel = false;

    public string $cancelReason = '';

    public function mount(string $jadwal, MagangSeminarJadwalService $service): void
    {
        $record = $service->find($jadwal);
        Gate::authorize('view', $record);

        $this->jadwalId = $record->id;
    }

    // ---- Tambah peserta -------------------------------------------------

    public function openAdd(): void
    {
        $jadwal = $this->jadwal();
        Gate::authorize('schedule', $jadwal);

        if (! $jadwal->isActive()) {
            $this->toastError('Peserta hanya dapat ditambahkan pada jadwal berstatus Draft atau Terjadwal.');

            return;
        }

        $this->reset('addSearch', 'addShowAll', 'selected');
        $this->resetValidation();
        $this->showAdd = true;
    }

    public function closeAdd(): void
    {
        $this->showAdd = false;
        $this->reset('addSearch', 'addShowAll', 'selected');
        $this->resetValidation();
    }

    public function selectAllEligible(MagangSeminarJadwalService $service): void
    {
        $ids = $service->candidates($this->jadwal(), $this->addSearch, $this->addShowAll)
            ->whereNull('reason')
            ->map(fn (array $item) => (string) $item['peserta']->id)
            ->all();

        $this->selected = array_values(array_unique(array_merge($this->selected, $ids)));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function addParticipants(AddMagangSeminarPesertaAction $action): void
    {
        Gate::authorize('schedule', $this->jadwal());

        $this->resetValidation();
        $validated = $this->validateFormRequest(AddMagangSeminarPesertaRequest::class, ['peserta_ids' => array_values($this->selected)]);

        $count = $action->execute($this->jadwalId, $validated['peserta_ids']);

        $this->closeAdd();
        $this->toastSuccess($count.' peserta ditambahkan ke jadwal seminar.');
    }

    // ---- Kehadiran ------------------------------------------------------

    public function quickAttendance(string $rowId, string $status): void
    {
        if (! $this->guardAttendance()) {
            return;
        }

        $row = $this->row($rowId);
        $this->resetValidation();
        $validated = $this->validateFormRequest(RecordMagangKehadiranRequest::class, [
            'status' => $status,
            'attended_at' => $status === MagangKehadiranStatus::Present->value ? ($row->attendedTime() ?? '') : '',
            'notes' => (string) $row->notes,
        ]);

        app(RecordMagangSeminarKehadiranAction::class)->execute($rowId, MagangKehadiranData::fromArray($validated));
        $this->toastSuccess('Kehadiran dicatat: '.MagangKehadiranStatus::from($status)->label().'.');
    }

    public function openAttendance(string $rowId): void
    {
        if (! $this->guardAttendance()) {
            return;
        }

        $row = $this->row($rowId);
        $this->attendanceRowId = $row->id;
        $this->attendanceStatus = $row->attendance() === MagangKehadiranStatus::Pending ? MagangKehadiranStatus::Present->value : $row->attendance()->value;
        $this->attendedAt = $row->attendedTime() ?? now()->format('H:i');
        $this->attendanceNotes = (string) $row->notes;
        $this->resetValidation();
        $this->showAttendance = true;
    }

    public function closeAttendance(): void
    {
        $this->showAttendance = false;
        $this->reset('attendanceRowId', 'attendanceStatus', 'attendedAt', 'attendanceNotes');
        $this->resetValidation();
    }

    public function saveAttendance(RecordMagangSeminarKehadiranAction $action): void
    {
        if (! $this->attendanceRowId || ! $this->guardAttendance()) {
            return;
        }

        $this->resetValidation();
        $validated = $this->validateFormRequest(RecordMagangKehadiranRequest::class, [
            'status' => $this->attendanceStatus,
            'attended_at' => $this->attendanceStatus === MagangKehadiranStatus::Present->value ? $this->attendedAt : '',
            'notes' => $this->attendanceNotes,
        ]);

        $action->execute($this->attendanceRowId, MagangKehadiranData::fromArray($validated));

        $this->closeAttendance();
        $this->toastSuccess('Kehadiran peserta disimpan.');
    }

    public function markRemainingPresent(MagangSeminarJadwalService $service): void
    {
        if (! $this->guardAttendance()) {
            return;
        }

        $count = $service->markRemainingPresent($this->jadwalId);
        $count > 0
            ? $this->toastSuccess($count.' peserta ditandai Hadir.')
            : $this->toastInfo('Seluruh peserta sudah memiliki status kehadiran.');
    }

    // ---- Keluarkan peserta ----------------------------------------------

    public function openRemove(string $rowId): void
    {
        $jadwal = $this->jadwal();
        Gate::authorize('schedule', $jadwal);

        if (! $jadwal->isActive()) {
            $this->toastError('Peserta hanya dapat dikeluarkan dari jadwal berstatus Draft atau Terjadwal.');

            return;
        }

        $this->removeRowId = $this->row($rowId)->id;
        $this->removeReason = '';
        $this->resetValidation();
        $this->showRemove = true;
    }

    public function closeRemove(): void
    {
        $this->showRemove = false;
        $this->reset('removeRowId', 'removeReason');
    }

    public function removeParticipant(MagangSeminarJadwalService $service): void
    {
        Gate::authorize('schedule', $this->jadwal());

        if (! $this->removeRowId) {
            return;
        }

        $service->removeParticipant($this->removeRowId, trim($this->removeReason) ?: null);

        $this->closeRemove();
        $this->toastSuccess('Peserta dikeluarkan dari jadwal. Riwayat tetap tersimpan.');
    }

    // ---- Jadwalkan ulang ------------------------------------------------

    public function openReschedule(string $rowId): void
    {
        Gate::authorize('schedule', MagangSeminarJadwal::class);

        $row = $this->row($rowId);
        $jadwal = $this->jadwal();

        if (! $row->isActive() || ($jadwal->status === MagangSeminarJadwalStatus::Completed && $row->attendance() !== MagangKehadiranStatus::Absent)) {
            $this->toastError('Peserta ini tidak dapat dijadwalkan ulang.');

            return;
        }

        $this->rescheduleRowId = $row->id;
        $this->reset('targetJadwalId', 'rescheduleReason');
        $this->resetValidation();
        $this->showReschedule = true;
    }

    public function closeReschedule(): void
    {
        $this->showReschedule = false;
        $this->reset('rescheduleRowId', 'targetJadwalId', 'rescheduleReason');
        $this->resetValidation();
    }

    public function submitReschedule(RescheduleMagangSeminarPesertaAction $action): void
    {
        Gate::authorize('schedule', MagangSeminarJadwal::class);

        if (! $this->rescheduleRowId) {
            return;
        }

        $this->resetValidation();
        $validated = $this->validateFormRequest(RescheduleMagangSeminarPesertaRequest::class, [
            'target_jadwal_id' => $this->targetJadwalId,
            'reason' => $this->rescheduleReason,
        ]);

        $newRow = $action->execute($this->rescheduleRowId, $validated['target_jadwal_id'], $validated['reason'] ?? null);
        $newRow->loadMissing('jadwal');

        $this->closeReschedule();
        $this->toastSuccess('Peserta dijadwalkan ulang ke '.$newRow->jadwal?->code.'.');
    }

    // ---- Terbitkan, selesaikan, batalkan --------------------------------

    public function openPublish(): void
    {
        $jadwal = $this->jadwal();
        Gate::authorize('schedule', $jadwal);

        if ($jadwal->status !== MagangSeminarJadwalStatus::Draft) {
            $this->toastError('Hanya jadwal berstatus Draft yang dapat diterbitkan.');

            return;
        }

        $this->showPublish = true;
    }

    public function publish(MagangSeminarJadwalService $service): void
    {
        Gate::authorize('schedule', $this->jadwal());

        try {
            $record = $service->publish($this->jadwalId);
        } finally {
            $this->showPublish = false;
        }

        $this->toastSuccess('Jadwal '.$record->code.' diterbitkan. Email jadwal dikirim ke peserta.');
    }

    public function openComplete(): void
    {
        $jadwal = $this->jadwal();
        Gate::authorize('complete', $jadwal);

        $message = match (true) {
            $jadwal->status !== MagangSeminarJadwalStatus::Scheduled => 'Hanya jadwal berstatus Terjadwal yang dapat diselesaikan.',
            $jadwal->date->isFuture() => 'Seminar belum dapat diselesaikan sebelum tanggal pelaksanaan.',
            ! $jadwal->keikutsertaanAktif()->exists() => 'Belum ada peserta pada jadwal ini.',
            $jadwal->keikutsertaanAktif()->where('attendance_status', MagangKehadiranStatus::Pending->value)->exists() => 'Masih terdapat peserta yang belum memiliki status kehadiran.',
            default => null,
        };

        if ($message) {
            $this->toastError($message);

            return;
        }

        $this->showComplete = true;
    }

    public function complete(CompleteMagangSeminarJadwalAction $action): void
    {
        Gate::authorize('complete', $this->jadwal());

        try {
            $record = $action->execute($this->jadwalId);
        } finally {
            $this->showComplete = false;
        }

        $this->toastSuccess('Seminar '.$record->code.' diselesaikan. Peserta yang hadir berstatus Selesai.');
    }

    public function openCancel(): void
    {
        $jadwal = $this->jadwal();
        Gate::authorize('cancel', $jadwal);

        if (! $jadwal->isActive()) {
            $this->toastError('Jadwal berstatus "'.$jadwal->status->label().'" tidak dapat dibatalkan.');

            return;
        }

        $this->cancelReason = '';
        $this->resetValidation();
        $this->showCancel = true;
    }

    public function closeCancel(): void
    {
        $this->showCancel = false;
        $this->reset('cancelReason');
        $this->resetValidation();
    }

    public function submitCancel(CancelMagangSeminarJadwalAction $action): void
    {
        Gate::authorize('cancel', $this->jadwal());

        $this->resetValidation();
        $validated = $this->validateFormRequest(CancelMagangSeminarJadwalRequest::class, ['reason' => $this->cancelReason]);
        $record = $action->execute($this->jadwalId, $validated['reason']);

        $this->closeCancel();
        $this->toastSuccess('Jadwal '.$record->code.' dibatalkan. Peserta dapat dijadwalkan ulang.');
    }

    public function render(MagangSeminarJadwalService $service)
    {
        $record = $service->find($this->jadwalId);
        $active = $record->keikutsertaan->filter(fn (MagangSeminarJadwalPeserta $row) => $row->isActive())->values();
        $inactive = $record->keikutsertaan->reject(fn (MagangSeminarJadwalPeserta $row) => $row->isActive())->values();
        $candidates = $this->showAdd ? $service->candidates($record, $this->addSearch, $this->addShowAll) : collect();
        $canReschedule = Gate::allows('schedule', MagangSeminarJadwal::class);

        return view('livewire.magang.seminar.jadwal-show', [
            'record' => $record,
            'participants' => $active,
            'formerParticipants' => $inactive,
            'reschedulable' => $active
                ->filter(fn (MagangSeminarJadwalPeserta $row) => $canReschedule && $this->isReschedulable($record, $row))
                ->pluck('id')
                ->all(),
            'stats' => [
                'total' => $active->count(),
                'present' => $active->filter(fn ($row) => $row->attendance() === MagangKehadiranStatus::Present)->count(),
                'absent' => $active->filter(fn ($row) => $row->attendance() === MagangKehadiranStatus::Absent)->count(),
                'pending' => $active->filter(fn ($row) => $row->attendance() === MagangKehadiranStatus::Pending)->count(),
                'institutions' => $active->map(fn ($row) => $row->peserta?->suratMasuk?->campus?->name)->filter()->unique()->count(),
            ],
            'candidates' => $candidates,
            'eligibleIds' => $candidates->whereNull('reason')->map(fn (array $item) => $item['peserta']->id)->values()->all(),
            'rescheduleOptions' => $this->showReschedule ? $service->activeOptions($record->id) : collect(),
            'rescheduleRow' => $this->rescheduleRowId ? $record->keikutsertaan->firstWhere('id', $this->rescheduleRowId) : null,
            'attendanceRow' => $this->attendanceRowId ? $record->keikutsertaan->firstWhere('id', $this->attendanceRowId) : null,
            'removeRow' => $this->removeRowId ? $record->keikutsertaan->firstWhere('id', $this->removeRowId) : null,
            'timeline' => $this->timeline($record->histories->sortByDesc('occurred_at')->values()),
            'canEdit' => $record->isEditable() && Gate::allows('update', $record),
            'canSchedule' => $record->isActive() && Gate::allows('schedule', $record),
            'canAttendance' => $record->allowsAttendance() && Gate::allows('attendance', $record),
            'canComplete' => $record->status === MagangSeminarJadwalStatus::Scheduled && Gate::allows('complete', $record),
            'canCancel' => $record->isActive() && Gate::allows('cancel', $record),
        ])->layout('components.layouts.app', ['title' => $this->title.' '.$record->code]);
    }

    /**
     * Jadwal aktif: pindahkan. Jadwal selesai: hanya peserta Tidak Hadir. Jadwal batal: peserta yang belum dijadwalkan lagi.
     */
    protected function isReschedulable(MagangSeminarJadwal $jadwal, MagangSeminarJadwalPeserta $row): bool
    {
        $pengajuan = $row->pengajuan;

        if (! $pengajuan || ! $pengajuan->is_current) {
            return false;
        }

        return match ($jadwal->status) {
            MagangSeminarJadwalStatus::Draft, MagangSeminarJadwalStatus::Scheduled => true,
            MagangSeminarJadwalStatus::Completed => $row->attendance() === MagangKehadiranStatus::Absent && $pengajuan->status === MagangSeminarStatus::Absent,
            default => $pengajuan->isSchedulable(),
        };
    }

    protected function guardAttendance(): bool
    {
        $jadwal = $this->jadwal();
        Gate::authorize('attendance', $jadwal);

        if (! $jadwal->allowsAttendance()) {
            $this->toastError($jadwal->status === MagangSeminarJadwalStatus::Scheduled
                ? 'Kehadiran dapat dicatat mulai tanggal pelaksanaan seminar.'
                : 'Kehadiran tidak dapat dicatat pada jadwal berstatus '.$jadwal->status->label().'.');

            return false;
        }

        return true;
    }

    protected function jadwal(): MagangSeminarJadwal
    {
        return MagangSeminarJadwal::query()->findOrFail($this->jadwalId);
    }

    protected function row(string $rowId): MagangSeminarJadwalPeserta
    {
        return MagangSeminarJadwalPeserta::query()->where('jadwal_id', $this->jadwalId)->findOrFail($rowId);
    }

    /**
     * @param  Collection<int, MagangSeminarHistory>  $histories
     * @return list<array{title: string, description: ?string, time: string, status: string}>
     */
    protected function timeline(Collection $histories): array
    {
        $labels = [
            'date' => 'Tanggal', 'start_time' => 'Mulai', 'end_time' => 'Selesai',
            'location' => 'Lokasi', 'notes' => 'Catatan', 'attendance_status' => 'Kehadiran',
        ];

        $format = function (string $field, $value) {
            if ($value === null || $value === '') {
                return '—';
            }

            return match ($field) {
                'date' => Carbon::parse($value)->translatedFormat('d M Y'),
                'attendance_status' => MagangKehadiranStatus::tryFrom((string) $value)?->label() ?? $value,
                default => (string) $value,
            };
        };

        return $histories
            ->reject(fn (MagangSeminarHistory $history) => $history->peserta_id !== null && $history->event === MagangSeminarEvent::ScheduleCancelled)
            ->map(function (MagangSeminarHistory $history) use ($labels, $format) {
                $changes = collect($history->changes ?? [])
                    ->map(fn ($change, $field) => ($labels[$field] ?? $field).': '.$format($field, $change['from'] ?? null).' → '.$format($field, $change['to'] ?? null))
                    ->implode('; ');

                return [
                    'title' => $history->event?->label() ?? (string) $history->event,
                    'description' => collect([$history->subject, $changes ?: null, $history->notes])->filter()->implode(' · '),
                    'time' => $history->occurred_at?->translatedFormat('d M Y H:i').' · '.($history->actor?->name ?? 'Sistem'),
                    'status' => $history->event?->timelineStatus() ?? 'default',
                ];
            })->values()->all();
    }
}
