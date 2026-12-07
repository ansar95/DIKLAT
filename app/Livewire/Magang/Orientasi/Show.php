<?php

namespace App\Livewire\Magang\Orientasi;

use App\Actions\Magang\AddMagangOrientasiPesertaAction;
use App\Actions\Magang\CancelMagangOrientasiAction;
use App\Actions\Magang\CompleteMagangOrientasiAction;
use App\Actions\Magang\RecordMagangKehadiranAction;
use App\Actions\Magang\RescheduleMagangOrientasiPesertaAction;
use App\DTOs\Magang\MagangKehadiranData;
use App\Http\Requests\Magang\AddMagangOrientasiPesertaRequest;
use App\Http\Requests\Magang\CancelMagangOrientasiRequest;
use App\Http\Requests\Magang\RecordMagangKehadiranRequest;
use App\Http\Requests\Magang\RescheduleMagangOrientasiPesertaRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangOrientasi;
use App\Models\Magang\MagangOrientasiHistory;
use App\Models\Magang\MagangOrientasiPeserta;
use App\Services\Magang\MagangOrientasiService;
use App\Support\Enums\MagangKehadiranStatus;
use App\Support\Enums\MagangOrientasiStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail jadwal orientasi: peserta, kehadiran, penyelesaian, pembatalan, dan penjadwalan ulang.
 */
#[Layout('components.layouts.app')]
#[Title('Detail Orientasi Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Detail Orientasi';

    public string $orientasiId;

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

    public string $targetOrientasiId = '';

    public string $rescheduleReason = '';

    public bool $showPublish = false;

    public bool $showComplete = false;

    public bool $showCancel = false;

    public string $cancelReason = '';

    public function mount(string $orientasi, MagangOrientasiService $service): void
    {
        $record = $service->find($orientasi);
        Gate::authorize('view', $record);

        $this->orientasiId = $record->id;
    }

    // ---- Tambah peserta -------------------------------------------------

    public function openAdd(): void
    {
        $orientasi = $this->orientasi();
        Gate::authorize('schedule', $orientasi);

        if (! $orientasi->isActive()) {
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

    public function selectAllEligible(MagangOrientasiService $service): void
    {
        $ids = $service->candidates($this->orientasi(), $this->addSearch, $this->addShowAll)
            ->whereNull('reason')
            ->map(fn (array $item) => (string) $item['peserta']->id)
            ->all();

        $this->selected = array_values(array_unique(array_merge($this->selected, $ids)));
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function addParticipants(AddMagangOrientasiPesertaAction $action): void
    {
        Gate::authorize('schedule', $this->orientasi());

        $this->resetValidation();
        $validated = $this->validateFormRequest(AddMagangOrientasiPesertaRequest::class, ['peserta_ids' => array_values($this->selected)]);

        $count = $action->execute($this->orientasiId, $validated['peserta_ids']);

        $this->closeAdd();
        $this->toastSuccess($count.' peserta ditambahkan ke jadwal orientasi.');
    }

    // ---- Kehadiran ------------------------------------------------------

    public function quickAttendance(string $rowId, string $status): void
    {
        if (! $this->guardAttendance()) {
            return;
        }

        $action = app(RecordMagangKehadiranAction::class);
        $row = $this->row($rowId);
        $this->resetValidation();
        $validated = $this->validateFormRequest(RecordMagangKehadiranRequest::class, [
            'status' => $status,
            'attended_at' => $status === MagangKehadiranStatus::Present->value ? ($row->attendedTime() ?? '') : '',
            'notes' => (string) $row->notes,
        ]);

        $action->execute($rowId, MagangKehadiranData::fromArray($validated));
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

    public function saveAttendance(RecordMagangKehadiranAction $action): void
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

    public function markRemainingPresent(MagangOrientasiService $service): void
    {
        if (! $this->guardAttendance()) {
            return;
        }

        $count = $service->markRemainingPresent($this->orientasiId);
        $count > 0
            ? $this->toastSuccess($count.' peserta ditandai Hadir.')
            : $this->toastInfo('Seluruh peserta sudah memiliki status kehadiran.');
    }

    // ---- Keluarkan peserta ----------------------------------------------

    public function openRemove(string $rowId): void
    {
        $orientasi = $this->orientasi();
        Gate::authorize('schedule', $orientasi);

        if (! $orientasi->isActive()) {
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

    public function removeParticipant(MagangOrientasiService $service): void
    {
        Gate::authorize('schedule', $this->orientasi());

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
        Gate::authorize('schedule', MagangOrientasi::class);

        $row = $this->row($rowId);
        $orientasi = $this->orientasi();

        if (! $row->isActive() || ($orientasi->status === MagangOrientasiStatus::Completed && $row->attendance() !== MagangKehadiranStatus::Absent)) {
            $this->toastError('Peserta ini tidak dapat dijadwalkan ulang.');

            return;
        }

        $this->rescheduleRowId = $row->id;
        $this->reset('targetOrientasiId', 'rescheduleReason');
        $this->resetValidation();
        $this->showReschedule = true;
    }

    public function closeReschedule(): void
    {
        $this->showReschedule = false;
        $this->reset('rescheduleRowId', 'targetOrientasiId', 'rescheduleReason');
        $this->resetValidation();
    }

    public function submitReschedule(RescheduleMagangOrientasiPesertaAction $action): void
    {
        Gate::authorize('schedule', MagangOrientasi::class);

        if (! $this->rescheduleRowId) {
            return;
        }

        $this->resetValidation();
        $validated = $this->validateFormRequest(RescheduleMagangOrientasiPesertaRequest::class, [
            'target_orientasi_id' => $this->targetOrientasiId,
            'reason' => $this->rescheduleReason,
        ]);

        $newRow = $action->execute($this->rescheduleRowId, $validated['target_orientasi_id'], $validated['reason'] ?? null);
        $newRow->loadMissing('orientasi');

        $this->closeReschedule();
        $this->toastSuccess('Peserta dijadwalkan ulang ke '.$newRow->orientasi?->code.'.');
    }

    // ---- Terbitkan, selesaikan, batalkan --------------------------------

    public function openPublish(): void
    {
        $orientasi = $this->orientasi();
        Gate::authorize('schedule', $orientasi);

        if ($orientasi->status !== MagangOrientasiStatus::Draft) {
            $this->toastError('Hanya jadwal berstatus Draft yang dapat diterbitkan.');

            return;
        }

        $this->showPublish = true;
    }

    public function publish(MagangOrientasiService $service): void
    {
        Gate::authorize('schedule', $this->orientasi());

        try {
            $record = $service->publish($this->orientasiId);
        } finally {
            $this->showPublish = false;
        }

        $this->toastSuccess('Jadwal '.$record->code.' diterbitkan. Email jadwal dikirim ke peserta.');
    }

    public function openComplete(): void
    {
        $orientasi = $this->orientasi();
        Gate::authorize('complete', $orientasi);

        $message = match (true) {
            $orientasi->status !== MagangOrientasiStatus::Scheduled => 'Hanya jadwal berstatus Terjadwal yang dapat diselesaikan.',
            $orientasi->date->isFuture() => 'Orientasi belum dapat diselesaikan sebelum tanggal pelaksanaan.',
            ! $orientasi->keikutsertaanAktif()->exists() => 'Belum ada peserta pada jadwal ini.',
            $orientasi->keikutsertaanAktif()->where('attendance_status', MagangKehadiranStatus::Pending->value)->exists() => 'Masih terdapat peserta yang belum memiliki status kehadiran.',
            default => null,
        };

        if ($message) {
            $this->toastError($message);

            return;
        }

        $this->showComplete = true;
    }

    public function complete(CompleteMagangOrientasiAction $action): void
    {
        Gate::authorize('complete', $this->orientasi());

        try {
            $record = $action->execute($this->orientasiId);
        } finally {
            $this->showComplete = false;
        }

        $this->toastSuccess('Orientasi '.$record->code.' diselesaikan. Peserta yang hadir siap ditempatkan.');
    }

    public function openCancel(): void
    {
        $orientasi = $this->orientasi();
        Gate::authorize('cancel', $orientasi);

        if (! $orientasi->isActive()) {
            $this->toastError('Jadwal berstatus "'.$orientasi->status->label().'" tidak dapat dibatalkan.');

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

    public function submitCancel(CancelMagangOrientasiAction $action): void
    {
        Gate::authorize('cancel', $this->orientasi());

        $this->resetValidation();
        $validated = $this->validateFormRequest(CancelMagangOrientasiRequest::class, ['reason' => $this->cancelReason]);
        $record = $action->execute($this->orientasiId, $validated['reason']);

        $this->closeCancel();
        $this->toastSuccess('Jadwal '.$record->code.' dibatalkan. Peserta dapat dijadwalkan ulang.');
    }

    public function render(MagangOrientasiService $service)
    {
        $record = $service->find($this->orientasiId);
        $active = $record->keikutsertaan->filter(fn (MagangOrientasiPeserta $row) => $row->isActive())->values();
        $inactive = $record->keikutsertaan->reject(fn (MagangOrientasiPeserta $row) => $row->isActive())->values();
        $candidates = $this->showAdd ? $service->candidates($record, $this->addSearch, $this->addShowAll) : collect();

        return view('livewire.magang.orientasi.show', [
            'record' => $record,
            'participants' => $active,
            'formerParticipants' => $inactive,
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
            'canReschedule' => Gate::allows('schedule', MagangOrientasi::class),
            'canAttendance' => $record->allowsAttendance() && Gate::allows('attendance', $record),
            'canComplete' => $record->status === MagangOrientasiStatus::Scheduled && Gate::allows('complete', $record),
            'canCancel' => $record->isActive() && Gate::allows('cancel', $record),
        ])->layout('components.layouts.app', ['title' => $this->title.' '.$record->code]);
    }

    protected function guardAttendance(): bool
    {
        $orientasi = $this->orientasi();
        Gate::authorize('attendance', $orientasi);

        if (! $orientasi->allowsAttendance()) {
            $this->toastError($orientasi->status === MagangOrientasiStatus::Scheduled
                ? 'Kehadiran dapat dicatat mulai tanggal pelaksanaan orientasi.'
                : 'Kehadiran tidak dapat dicatat pada jadwal berstatus '.$orientasi->status->label().'.');

            return false;
        }

        return true;
    }

    protected function orientasi(): MagangOrientasi
    {
        return MagangOrientasi::query()->findOrFail($this->orientasiId);
    }

    protected function row(string $rowId): MagangOrientasiPeserta
    {
        return MagangOrientasiPeserta::query()->where('orientasi_id', $this->orientasiId)->findOrFail($rowId);
    }

    /**
     * @param  Collection<int, MagangOrientasiHistory>  $histories
     * @return list<array{title: string, description: ?string, time: string, status: string}>
     */
    protected function timeline(Collection $histories): array
    {
        $labels = [
            'title' => 'Judul', 'date' => 'Tanggal', 'start_time' => 'Mulai', 'end_time' => 'Selesai',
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

        return $histories->map(function (MagangOrientasiHistory $history) use ($labels, $format) {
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
