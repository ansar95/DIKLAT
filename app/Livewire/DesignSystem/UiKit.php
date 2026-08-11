<?php

namespace App\Livewire\DesignSystem;

use App\Livewire\Concerns\InteractsWithToast;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('UI Kit')]
class UiKit extends Component
{
    use InteractsWithToast;

    public string $title = 'UI Kit';

    public string $description = 'Showcase lengkap Design System DIKLAT RSUD Daya.';

    public int $progress = 64;

    public bool $notificationsEnabled = true;

    public function notify(string $type = 'success'): void
    {
        $messages = [
            'success' => ['Berhasil', 'Tindakan berhasil diproses.'],
            'info' => ['Informasi', 'Ini adalah toast informasi.'],
            'warning' => ['Perhatian', 'Harap periksa kembali data Anda.'],
            'danger' => ['Gagal', 'Terjadi kesalahan pada proses.'],
        ];

        [$title, $message] = $messages[$type] ?? $messages['info'];

        $this->toast($type, $title, $message);
    }

    public function render()
    {
        return view('livewire.design-system.ui-kit', [
            'title' => $this->title,
            'description' => $this->description,
            'progress' => $this->progress,
            'notificationsEnabled' => $this->notificationsEnabled,
        ])->layout('components.layouts.app', [
            'title' => $this->title,
        ]);
    }
}
