<?php

namespace App\Livewire\Auth;

use App\Services\Auth\StaffAuthService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.landing')]
#[Title('Masuk')]
class Login extends Component
{
    public string $identifier = '';

    public string $password = '';

    public bool $remember = false;

    public function login(StaffAuthService $authService): void
    {
        $this->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], [
            'identifier' => 'Username / Email',
            'password' => 'Password',
        ]);

        $authService->attemptLogin(
            $this->identifier,
            $this->password,
            $this->remember,
            request(),
        );

        session()->regenerate();

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('components.layouts.landing', [
                'title' => 'Masuk · '.config('diklat.name'),
            ]);
    }
}
