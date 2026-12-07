<?php

namespace App\Livewire\Magang\Seminar;

use App\Actions\Magang\AddMagangSeminarPesertaAction;
use App\Actions\Magang\DecideMagangSeminarAction;
use App\DTOs\Magang\MagangSeminarDecisionData;
use App\Http\Requests\Magang\AddMagangSeminarPesertaRequest;
use App\Http\Requests\Magang\DecideMagangSeminarRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSeminarJadwal;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Services\Magang\MagangSeminarJadwalService;
use App\Services\Magang\MagangSeminarService;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail & verifikasi pengajuan seminar oleh petugas DIKLAT: Setujui, Minta Revisi, Tolak, lalu jadwalkan.
 */
#[Layout('components.layouts.app')]
#[Title('Pengajuan Seminar Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Pengajuan Seminar';

    public string $pengajuanId;

    public string $decision = '';

    public string $decisionNotes = '';

    public bool $showDecision = false;

    public bool $showAssign = false;

    public string $assignTargetId = '';

    public function mount(string $pengajuan, MagangSeminarService $service): void
    {
        $record = $service->findPengajuan($pengajuan);
        Gate::authorize('view', $record);

        $this->pengajuanId = $record->id;
    }

    public function openDecision(string $decision): void
    {
        $record = $this->pengajuan();
        Gate::authorize('verify', $record);

        if (! in_array($decision, MagangSeminarDecisionData::decisions(), true)) {
            return;
        }

        $this->decision = $decision;
        $this->decisionNotes = '';
        $this->resetValidation();
        $this->showDecision = true;
    }

    public function closeDecision(): void
    {
        $this->showDecision = false;
        $this->reset('decision', 'decisionNotes');
        $this->resetValidation();
    }

    public function submitDecision(DecideMagangSeminarAction $action): void
    {
        Gate::authorize('verify', $this->pengajuan());

        $this->resetValidation();
        $validated = $this->validateFormRequest(DecideMagangSeminarRequest::class, [
            'decision' => $this->decision,
            'notes' => $this->decisionNotes,
        ]);

        $record = $action->execute($this->pengajuanId, MagangSeminarDecisionData::fromArray($validated));

        $this->closeDecision();
        $this->toastSuccess(match ($record->status) {
            MagangSeminarStatus::Approved => 'Pengajuan seminar disetujui. Peserta siap dijadwalkan.',
            MagangSeminarStatus::RevisionRequired => 'Permintaan revisi dikirim ke peserta.',
            default => 'Pengajuan seminar ditolak.',
        });
    }

    public function openAssign(): void
    {
        Gate::authorize('schedule', MagangSeminarJadwal::class);

        if (! $this->pengajuan()->isSchedulable()) {
            $this->toastError('Peserta belum dapat dijadwalkan pada status saat ini.');

            return;
        }

        $this->assignTargetId = '';
        $this->resetValidation();
        $this->showAssign = true;
    }

    public function closeAssign(): void
    {
        $this->showAssign = false;
        $this->assignTargetId = '';
        $this->resetValidation();
    }

    public function assign(AddMagangSeminarPesertaAction $action): void
    {
        Gate::authorize('schedule', MagangSeminarJadwal::class);

        $this->resetValidation();

        if ($this->assignTargetId === '') {
            $this->addError('assignTargetId', 'Pilih jadwal seminar tujuan.');

            return;
        }

        $record = $this->pengajuan();
        $validated = $this->validateFormRequest(AddMagangSeminarPesertaRequest::class, ['peserta_ids' => [$record->peserta_id]]);
        $action->execute($this->assignTargetId, $validated['peserta_ids']);
        $target = $this->assignTargetId;

        $this->closeAssign();
        $this->toastSuccess('Peserta ditambahkan ke jadwal seminar.');
        $this->redirect(route('magang.seminar.jadwal.show', $target), navigate: true);
    }

    public function render(MagangSeminarService $service, MagangSeminarJadwalService $jadwalService)
    {
        $record = $service->findPengajuan($this->pengajuanId);
        $peserta = $record->peserta;
        $record->is_current
            ? $peserta->setRelation('seminarAktif', $record)
            : $peserta->loadMissing(['seminarAktif.chooser', 'seminarAktif.keikutsertaan.jadwal']);

        return view('livewire.magang.seminar.show', [
            'record' => $record,
            'peserta' => $peserta,
            'card' => $service->card($peserta),
            'timeline' => $service->timeline($peserta),
            'readiness' => $service->completionReadiness($peserta),
            'histories' => $service->histories($peserta->id)->sortByDesc('occurred_at')->values(),
            'rows' => $record->keikutsertaan,
            'canVerify' => $record->is_current && $record->status === MagangSeminarStatus::Submitted && Gate::allows('verify', $record),
            'canAssign' => $record->is_current && $record->isSchedulable() && Gate::allows('schedule', MagangSeminarJadwal::class),
            'canCreateSchedule' => Gate::allows('create', MagangSeminarJadwal::class),
            'canChoose' => Gate::allows('choose', [MagangSeminarPengajuan::class, $peserta]),
            'assignOptions' => $this->showAssign ? $jadwalService->activeOptions() : collect(),
        ])->layout('components.layouts.app', ['title' => $this->title.' · '.$peserta->full_name]);
    }

    protected function pengajuan(): MagangSeminarPengajuan
    {
        return MagangSeminarPengajuan::query()->findOrFail($this->pengajuanId);
    }
}
