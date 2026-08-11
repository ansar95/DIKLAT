<?php

namespace App\Livewire\Auth;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.landing')]
#[Title('DIKLAT RSUD Daya')]
class Landing extends Component
{
    public function render()
    {
        return view('livewire.auth.landing')
            ->layout('components.layouts.landing', [
                'title' => config('diklat.name'),
            ]);
    }
}
