<?php

namespace App\Livewire\Magang\Tarif;

use App\Actions\Magang\DetermineMagangTariffAction;
use App\Http\Requests\Magang\DetermineMagangTariffRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Magang\MagangTagihan;
use App\Services\Magang\MagangTariffService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Penetapan Tarif Magang')]
class Form extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Penetapan Tarif Magang';

    public string $pesertaId;

    public string $tariff_id = '';

    public bool $override = false;

    public string $amount = '';

    public string $override_reason = '';

    public string $notes = '';

    public bool $showConfirm = false;

    public function mount(string $peserta, MagangTariffService $service): void
    {
        Gate::authorize('determine', MagangTagihan::class);

        $this->pesertaId = $service->findPeserta($peserta)->id;

        $tariffs = $service->availableTariffs();
        if ($tariffs->count() === 1) {
            $this->tariff_id = (string) $tariffs->first()->id;
        }
    }

    public function updatedOverride(bool $value): void
    {
        if (! $value) {
            $this->reset('amount', 'override_reason');
            $this->resetValidation(['amount', 'override_reason']);
        }
    }

    public function confirm(): void
    {
        Gate::authorize('determine', MagangTagihan::class);
        $this->resetValidation();
        $this->validateFormRequest(DetermineMagangTariffRequest::class, $this->formData());
        $this->showConfirm = true;
    }

    public function save(DetermineMagangTariffAction $action): void
    {
        Gate::authorize('determine', MagangTagihan::class);

        if ($this->override) {
            Gate::authorize('override', MagangTagihan::class);
        }

        $this->resetValidation();
        $validated = $this->validateFormRequest(DetermineMagangTariffRequest::class, $this->formData());

        try {
            $tagihan = $action->execute($this->pesertaId, $validated);
        } catch (ValidationException $e) {
            $this->showConfirm = false;

            throw $e;
        }

        $this->toastSuccess('Tarif ditetapkan. Invoice '.$tagihan->invoice_number.' telah diterbitkan.');
        $this->redirect(route('magang.tagihan.show', $tagihan->id), navigate: true);
    }

    public function render(MagangTariffService $service)
    {
        $peserta = $service->findPeserta($this->pesertaId);
        $tariffs = $service->availableTariffs();
        $selected = $tariffs->firstWhere('id', $this->tariff_id);

        return view('livewire.magang.tarif.form', [
            'peserta' => $peserta,
            'tariffs' => $tariffs,
            'selected' => $selected,
            'canOverride' => Gate::allows('override', MagangTagihan::class),
            'finalAmount' => $this->override && is_numeric($this->amount) ? (float) $this->amount : (float) ($selected?->amount ?? 0),
            'canManageMaster' => (bool) auth()->user()?->hasEffectivePermission('master_data.view'),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'tariff_id' => $this->tariff_id,
            'override' => $this->override,
            'amount' => $this->override ? $this->amount : null,
            'override_reason' => $this->override ? $this->override_reason : null,
            'notes' => $this->notes,
        ];
    }
}
