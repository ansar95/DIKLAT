<?php

namespace App\Livewire\Magang\Seminar;

use App\Actions\Magang\ChooseMagangSeminarOptionAction;
use App\Actions\Magang\SaveMagangSeminarPengajuanAction;
use App\DTOs\Magang\MagangSeminarPengajuanData;
use App\Http\Requests\Magang\SaveMagangSeminarPengajuanRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Services\Magang\MagangSeminarService;
use App\Support\Enums\MagangSeminarStatus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pilihan seminar (opsional) satu peserta: Ya → pengajuan (judul & catatan), Tidak → Tidak Mengikuti.
 * Dipakai akun portal pemilik permohonan dan petugas DIKLAT (atas nama peserta).
 */
#[Layout('components.layouts.app')]
#[Title('Seminar Magang')]
class Pilihan extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Seminar Magang';

    public string $pesertaId;

    public bool $portal = false;

    public bool $showForm = false;

    public bool $confirmNo = false;

    public string $seminar_title = '';

    public string $notes = '';

    public function mount(string $peserta): void
    {
        $record = MagangPeserta::query()->findOrFail($peserta);
        Gate::authorize('choose', [MagangSeminarPengajuan::class, $record]);

        $this->pesertaId = $record->id;
        $this->portal = Route::currentRouteName() === 'magang.portal.seminar';
        $this->fillFromCurrent();
    }

    public function openYes(MagangSeminarService $service): void
    {
        $this->authorizeChoice();

        if (! in_array(MagangSeminarPengajuan::OPTION_YES, $service->availableOptions($service->findPeserta($this->pesertaId)), true)) {
            $this->toastError('Seminar tidak dapat diajukan pada status saat ini.');

            return;
        }

        $this->reset('seminar_title', 'notes');
        $this->resetValidation();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
        $this->fillFromCurrent();
    }

    public function submitYes(ChooseMagangSeminarOptionAction $action): void
    {
        $this->authorizeChoice();

        $this->resetValidation();
        $validated = $this->validateFormRequest(SaveMagangSeminarPengajuanRequest::class, $this->formData());
        $action->execute($this->pesertaId, MagangSeminarPengajuan::OPTION_YES, MagangSeminarPengajuanData::fromArray($validated));

        $this->showForm = false;
        $this->fillFromCurrent();
        $this->toastSuccess('Pengajuan seminar dikirim dan menunggu verifikasi DIKLAT.');
    }

    public function chooseNo(ChooseMagangSeminarOptionAction $action): void
    {
        $this->authorizeChoice();

        try {
            $action->execute($this->pesertaId, MagangSeminarPengajuan::OPTION_NO);
        } finally {
            $this->confirmNo = false;
        }

        $this->showForm = false;
        $this->toastSuccess('Pilihan tidak mengikuti seminar disimpan.');
    }

    /**
     * Simpan perubahan judul/catatan (sebelum diverifikasi) atau ajukan ulang setelah revisi.
     */
    public function saveSubmission(SaveMagangSeminarPengajuanAction $action, MagangSeminarService $service): void
    {
        $this->authorizeChoice();

        $current = $service->findPeserta($this->pesertaId)->seminarAktif;

        if (! $current || ! $current->isEditable()) {
            $this->toastError('Pengajuan seminar tidak dapat diubah pada status saat ini.');

            return;
        }

        $this->resetValidation();
        $validated = $this->validateFormRequest(SaveMagangSeminarPengajuanRequest::class, $this->formData());
        $wasRevision = $current->status === MagangSeminarStatus::RevisionRequired;
        $action->execute($current->id, MagangSeminarPengajuanData::fromArray($validated));

        $this->fillFromCurrent();
        $this->toastSuccess($wasRevision ? 'Pengajuan seminar diajukan ulang dan menunggu verifikasi.' : 'Perubahan pengajuan seminar disimpan.');
    }

    public function render(MagangSeminarService $service)
    {
        $record = $service->findPeserta($this->pesertaId);
        $current = $record->seminarAktif;
        $options = $service->availableOptions($record);

        return view('livewire.magang.seminar.pilihan', [
            'record' => $record,
            'current' => $current,
            'options' => $options,
            'final' => $record->hasCompletedFinalAssessment(),
            'card' => $service->card($record),
            'readiness' => $service->completionReadiness($record),
            'timeline' => $service->timeline($record),
            'previous' => $record->seminarPengajuan->reject(fn (MagangSeminarPengajuan $item) => $item->is_current)->values(),
            'histories' => $service->histories($record->id)->sortByDesc('occurred_at')->values(),
            'backUrl' => $this->portal
                ? route('magang.portal.show', $record->surat_masuk_id)
                : route('magang.peserta.show', $record->id),
            'canVerifyPage' => ! $this->portal && $current?->isParticipating() && Gate::allows('viewAny', MagangSeminarPengajuan::class),
        ])->layout('components.layouts.app', ['title' => $this->title.' · '.$record->full_name]);
    }

    protected function authorizeChoice(): void
    {
        Gate::authorize('choose', [MagangSeminarPengajuan::class, MagangPeserta::query()->findOrFail($this->pesertaId)]);
    }

    protected function fillFromCurrent(): void
    {
        $current = MagangSeminarPengajuan::query()
            ->where('peserta_id', $this->pesertaId)
            ->where('is_current', true)
            ->first();

        $this->seminar_title = (string) ($current?->isParticipating() ? $current->title : '');
        $this->notes = (string) ($current?->isParticipating() ? $current->notes : '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return ['title' => $this->seminar_title, 'notes' => $this->notes];
    }
}
