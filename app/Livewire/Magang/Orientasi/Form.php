<?php

namespace App\Livewire\Magang\Orientasi;

use App\Actions\Magang\SaveMagangOrientasiAction;
use App\DTOs\Magang\MagangOrientasiData;
use App\Http\Requests\Magang\SaveMagangOrientasiRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangOrientasi;
use App\Services\Magang\MagangOrientasiService;
use App\Support\Enums\MagangOrientasiStatus;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Jadwal Orientasi Magang')]
class Form extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Jadwal Orientasi';

    public ?string $orientasiId = null;

    public string $date = '';

    public string $start_time = '08:00';

    public string $end_time = '12:00';

    public string $location = '';

    public string $orientation_title = 'Orientasi Peserta Magang';

    public string $notes = '';

    public string $change_note = '';

    public function mount(MagangOrientasiService $service, ?string $orientasi = null): void
    {
        if ($orientasi === null) {
            Gate::authorize('create', MagangOrientasi::class);
            $this->title = 'Tambah Jadwal Orientasi';

            return;
        }

        $record = $service->find($orientasi);

        if (! $record->isEditable()) {
            throw new HttpResponseException(new RedirectResponse(route('magang.orientasi.show', $record->id)));
        }

        Gate::authorize('update', $record);

        $this->title = 'Ubah Jadwal Orientasi';
        $this->orientasiId = $record->id;
        $this->date = $record->date->format('Y-m-d');
        $this->start_time = $record->startTime();
        $this->end_time = $record->endTime();
        $this->location = $record->location;
        $this->orientation_title = $record->title;
        $this->notes = (string) $record->notes;
    }

    public function save(bool $publish = false): void
    {
        $action = app(SaveMagangOrientasiAction::class);
        $record = $this->orientasiId ? app(MagangOrientasiService::class)->find($this->orientasiId) : null;

        if ($record) {
            Gate::authorize('update', $record);
        } else {
            Gate::authorize('create', MagangOrientasi::class);

            if ($publish) {
                Gate::authorize('schedule', MagangOrientasi::class);
            }
        }

        $this->resetValidation();
        $validated = $this->validateFormRequest(SaveMagangOrientasiRequest::class, $this->formData());

        $orientasi = $action->execute(MagangOrientasiData::fromArray($validated), $this->orientasiId, $publish);

        $this->toastSuccess(match (true) {
            $record !== null => 'Jadwal orientasi '.$orientasi->code.' diperbarui.',
            $publish => 'Jadwal orientasi '.$orientasi->code.' dibuat dan diterbitkan.',
            default => 'Jadwal orientasi '.$orientasi->code.' disimpan sebagai draft.',
        });

        $this->redirect(route('magang.orientasi.show', $orientasi->id), navigate: true);
    }

    public function render(MagangOrientasiService $service)
    {
        $record = $this->orientasiId ? $service->find($this->orientasiId) : null;

        return view('livewire.magang.orientasi.form', [
            'record' => $record,
            'participantCount' => $record?->keikutsertaan->whereNull('removed_at')->count() ?? 0,
            'isScheduled' => $record?->status === MagangOrientasiStatus::Scheduled,
            'canSchedule' => Gate::allows('schedule', MagangOrientasi::class),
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
            'title' => $this->orientation_title,
            'notes' => $this->notes,
            'change_note' => $this->orientasiId ? $this->change_note : null,
        ];
    }
}
