<?php

namespace App\Livewire\Concerns;

trait InteractsWithToast
{
    public function toast(string $type, string $title, ?string $message = null): void
    {
        $this->dispatch('notify', type: $type, title: $title, message: $message);

        $this->js(sprintf(
            "window.dispatchEvent(new CustomEvent('notify', { detail: %s }))",
            json_encode([
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        ));
    }

    public function toastSuccess(string $title, ?string $message = null): void
    {
        $this->toast('success', $title, $message);
    }

    public function toastError(string $title, ?string $message = null): void
    {
        $this->toast('danger', $title, $message);
    }

    public function toastWarning(string $title, ?string $message = null): void
    {
        $this->toast('warning', $title, $message);
    }

    public function toastInfo(string $title, ?string $message = null): void
    {
        $this->toast('info', $title, $message);
    }
}
