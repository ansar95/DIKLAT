<?php

namespace App\Livewire\Letters;

use App\Services\Approval\ApprovalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.public')]
#[Title('Verifikasi Surat')]
class Verify extends Component
{
    public string $uuid;

    public function mount(string $uuid): void
    {
        $this->uuid = $uuid;
    }

    public function render(ApprovalService $service)
    {
        $letter = $service->findLetterByUuid($this->uuid);

        return view('livewire.letters.verify', [
            'letter' => $letter,
            'isValid' => $letter?->isValid() ?? false,
        ])->layout('components.layouts.public', [
            'title' => $letter ? 'Verifikasi '.$letter->letter_number : 'Verifikasi Surat',
        ]);
    }
}
