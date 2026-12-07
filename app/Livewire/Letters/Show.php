<?php

namespace App\Livewire\Letters;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Services\Approval\ApprovalService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Surat')]
class Show extends Component
{
    use InteractsWithToast;
    use WithPageMeta;

    public string $letterId;

    public string $title = 'Surat';

    public string $description = 'Preview dan unduh surat yang telah diterbitkan.';

    public function mount(string $letter): void
    {
        $this->letterId = $letter;
        $record = app(ApprovalService::class)->findLetter($letter);
        Gate::authorize('view', $record);
        $this->title = $record->typeLabel().' '.$record->letter_number;
    }

    public function render(ApprovalService $service)
    {
        $letter = $service->findLetter($this->letterId);
        Gate::authorize('view', $letter);

        return view('livewire.letters.show', [
            'letter' => $letter,
            'application' => $letter->application,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
