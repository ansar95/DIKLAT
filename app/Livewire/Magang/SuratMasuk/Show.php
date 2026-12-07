<?php

namespace App\Livewire\Magang\SuratMasuk;

use App\Actions\Magang\SaveMagangPortalAccountAction;
use App\Http\Requests\Magang\SaveMagangPortalAccountRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangSuratMasuk;
use App\Services\Magang\MagangPortalAccountService;
use App\Services\Magang\MagangSuratMasukService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Surat Masuk Magang')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Detail Surat Masuk';

    public string $suratId;

    public bool $showPortalForm = false;

    public string $portalName = '';

    public string $portalEmail = '';

    public string $portalPhone = '';

    public function mount(string $suratMasuk, MagangSuratMasukService $service): void
    {
        $record = $service->find($suratMasuk);
        Gate::authorize('view', $record);

        $this->suratId = $record->id;
    }

    public function openPortalForm(): void
    {
        Gate::authorize('managePortalAccount', $this->surat());

        $this->reset('portalName', 'portalEmail', 'portalPhone');
        $this->resetValidation();
        $this->showPortalForm = true;
    }

    public function closePortalForm(): void
    {
        $this->showPortalForm = false;
        $this->resetValidation();
    }

    public function savePortalAccount(SaveMagangPortalAccountAction $action): void
    {
        Gate::authorize('managePortalAccount', $this->surat());

        $validated = $this->validateFormRequest(SaveMagangPortalAccountRequest::class, [
            'name' => $this->portalName,
            'email' => $this->portalEmail,
            'phone' => $this->portalPhone,
        ]);

        $action->execute($this->suratId, $validated);

        $this->closePortalForm();
        $this->toastSuccess('Akun portal permohonan dihubungkan.', 'Informasi login dikirim ke email akun bila akun baru dibuat.');
    }

    public function resendPortalAccess(MagangPortalAccountService $service): void
    {
        Gate::authorize('managePortalAccount', $this->surat());

        $user = $service->resendAccess($this->suratId);
        $this->toastSuccess('Password baru dikirim ke '.$user->email.'.');
    }

    public function unlinkPortalAccount(MagangPortalAccountService $service): void
    {
        Gate::authorize('managePortalAccount', $this->surat());

        $service->unlink($this->suratId);
        $this->toastSuccess('Akun portal dilepas dari permohonan ini.');
    }

    public function render(MagangSuratMasukService $service)
    {
        $record = $service->find($this->suratId);
        $record->loadMissing('portalUser');

        return view('livewire.magang.surat-masuk.show', [
            'record' => $record,
            'requirements' => $service->requirements(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function surat(): MagangSuratMasuk
    {
        return MagangSuratMasuk::query()->findOrFail($this->suratId);
    }
}
