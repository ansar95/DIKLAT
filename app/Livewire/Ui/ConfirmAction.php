<?php

namespace App\Livewire\Ui;

use App\Livewire\Concerns\InteractsWithToast;
use Livewire\Attributes\On;
use Livewire\Component;

class ConfirmAction extends Component
{
    use InteractsWithToast;

    public bool $open = false;

    public string $title = 'Konfirmasi';

    public string $message = 'Apakah Anda yakin ingin melanjutkan?';

    public string $confirmLabel = 'Ya, Lanjutkan';

    public string $cancelLabel = 'Batal';

    public string $event = 'confirmed';

    #[On('open-confirm')]
    public function openConfirm(
        string $title = 'Konfirmasi',
        string $message = 'Apakah Anda yakin ingin melanjutkan?',
        string $confirmLabel = 'Ya, Lanjutkan',
        string $cancelLabel = 'Batal',
        string $event = 'confirmed',
    ): void {
        $this->title = $title;
        $this->message = $message;
        $this->confirmLabel = $confirmLabel;
        $this->cancelLabel = $cancelLabel;
        $this->event = $event;
        $this->open = true;
    }

    public function confirm(): void
    {
        $this->open = false;
        $this->dispatch($this->event);
        $this->toastSuccess('Dikonfirmasi', 'Tindakan berhasil dikonfirmasi.');
    }

    public function cancel(): void
    {
        $this->open = false;
    }

    public function render()
    {
        return view('livewire.ui.confirm-action');
    }
}
