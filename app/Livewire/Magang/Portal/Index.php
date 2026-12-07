<?php

namespace App\Livewire\Magang\Portal;

use App\Livewire\Concerns\WithPageMeta;
use App\Models\Magang\MagangSuratMasuk;
use App\Services\Magang\MagangPortalAccountService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Portal permohonan magang: daftar permohonan milik akun institusi yang login.
 */
#[Layout('components.layouts.app')]
#[Title('Permohonan Magang')]
class Index extends Component
{
    use WithPageMeta;

    public string $title = 'Permohonan Magang';

    public function mount(MagangPortalAccountService $service): void
    {
        Gate::authorize('accessPortal', MagangSuratMasuk::class);

        $permohonan = $service->permohonanFor(Auth::user());

        if ($permohonan->count() === 1) {
            throw new HttpResponseException(new RedirectResponse(route('magang.portal.show', $permohonan->first()->id)));
        }
    }

    public function render(MagangPortalAccountService $service)
    {
        return view('livewire.magang.portal.index', [
            'permohonan' => $service->permohonanFor(Auth::user()),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }
}
