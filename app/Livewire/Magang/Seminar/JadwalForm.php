<?php

namespace App\Livewire\Magang\Seminar;

use App\Actions\Magang\SaveMagangSeminarJadwalAction;
use App\DTOs\Magang\MagangSeminarJadwalData;
use App\Http\Requests\Magang\SaveMagangSeminarJadwalRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSeminarJadwal;
use App\Services\Magang\MagangSeminarJadwalService;
use App\Support\Enums\MagangSeminarJadwalStatus;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jadwal Seminar Magang')]
class JadwalForm extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Jadwal Seminar';

    public ?string $jadwalId = null;

    public string $date = '';

    public string $start_time = '09:00';

    public string $end_time = '12:00';

    public string $location = '';

    public string $notes = '';

    public string $change_note = '';

    public function mount(MagangSeminarJadwalService $service, ?string $jadwal = null): void
    {
        if ($jadwal === null) {
            Gate::authorize('create', MagangSeminarJadwal::class);
            $this->title = 'Tambah Jadwal Seminar';

            return;
        }

        $record = $service->find($jadwal);

        if (! $record->isEditable()) {
            throw new HttpResponseException(new RedirectResponse(route('magang.seminar.jadwal.show', $record->id)));
        }

        Gate::authorize('update', $record);

        $this->title = 'Ubah Jadwal Seminar';
        $this->jadwalId = $record->id;
        $this->date = $record->date->format('Y-m-d');
        $this->start_time = $record->startTime();
        $this->end_time = $record->endTime();
        $this->location = $record->location;
        $this->notes = (string) $record->notes;
    }

    public function save(bool $publish = false): void
    {
        $action = app(SaveMagangSeminarJadwalAction::class);
        $record = $this->jadwalId ? app(MagangSeminarJadwalService::class)->find($this->jadwalId) : null;

        $record ? Gate::authorize('update', $record) : Gate::authorize('create', MagangSeminarJadwal::class);

        $this->resetValidation();
        $validated = $this->validateFormRequest(SaveMagangSeminarJadwalRequest::class, $this->formData());

        $jadwal = $action->execute(MagangSeminarJadwalData::fromArray($validated), $this->jadwalId, $publish);

        $this->toastSuccess(match (true) {
            $record !== null => 'Jadwal seminar '.$jadwal->code.' diperbarui.',
            $publish => 'Jadwal seminar '.$jadwal->code.' dibuat dan diterbitkan.',
            default => 'Jadwal seminar '.$jadwal->code.' disimpan sebagai draft.',
        });

        $this->redirect(route('magang.seminar.jadwal.show', $jadwal->id), navigate: true);
    }

    public function render(MagangSeminarJadwalService $service)
    {
        $record = $this->jadwalId ? $service->find($this->jadwalId) : null;

        return view('livewire.magang.seminar.jadwal-form', [
            'record' => $record,
            'participantCount' => $record?->keikutsertaan->whereNull('removed_at')->count() ?? 0,
            'isScheduled' => $record?->status === MagangSeminarJadwalStatus::Scheduled,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'date' => $this->date,
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'location' => $this->location,
            'notes' => $this->notes,
            'change_note' => $this->jadwalId ? $this->change_note : null,
        ];
    }
}
