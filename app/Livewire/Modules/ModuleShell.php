<?php

namespace App\Livewire\Modules;

use App\Livewire\Concerns\WithPageMeta;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class ModuleShell extends Component
{
    use WithPageMeta;

    public string $title = 'Modul';

    public string $description = '';

    public string $icon = 'heroicon-o-squares-2x2';

    public function mount(string $title, string $description = '', string $icon = 'heroicon-o-squares-2x2'): void
    {
        $this->title = $title;
        $this->description = $description;
        $this->icon = $icon;
    }

    public function render()
    {
        return view('livewire.modules.module-shell')
            ->layout('components.layouts.app', [
                'title' => $this->title,
            ]);
    }
}
