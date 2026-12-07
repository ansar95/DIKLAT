<?php

namespace App\Livewire\Letters;

use App\Services\Approval\ApprovalService;
use App\Services\Magang\MagangSuratSelesaiService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.public')]
#[Title('Verifikasi Surat')]
class Verify extends Component
{
    public string $uuid;

    public ?string $magangSuratId = null;

    public function mount(string $uuid, MagangSuratSelesaiService $magang): void
    {
        $this->uuid = $uuid;

        if (! app(ApprovalService::class)->findLetterByUuid($uuid)) {
            $this->magangSuratId = $magang->verifyPublic($uuid)?->id;
        }
    }

    public function render(ApprovalService $service, MagangSuratSelesaiService $magang)
    {
        if ($this->magangSuratId) {
            $surat = $magang->findByUuid($this->uuid);

            return view('livewire.letters.verify-magang', [
                'surat' => $surat,
                'isValid' => $surat->isIssued(),
            ])->layout('components.layouts.public', [
                'title' => 'Verifikasi '.$surat->nomor_surat,
            ]);
        }

        $letter = $service->findLetterByUuid($this->uuid);

        return view('livewire.letters.verify', [
            'letter' => $letter,
            'isValid' => $letter?->isValid() ?? false,
        ])->layout('components.layouts.public', [
            'title' => $letter ? 'Verifikasi '.$letter->letter_number : 'Verifikasi Surat',
        ]);
    }
}
