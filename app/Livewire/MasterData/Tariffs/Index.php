<?php

namespace App\Livewire\MasterData\Tariffs;

use App\Actions\Master\Tariff\CreateTariffAction;
use App\Actions\Master\Tariff\DeleteTariffAction;
use App\Actions\Master\Tariff\ToggleTariffActiveAction;
use App\Actions\Master\Tariff\UpdateTariffAction;
use App\Http\Requests\Master\StoreTariffRequest;
use App\Http\Requests\Master\UpdateTariffRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Service;
use App\Services\Master\ServiceService;
use App\Services\Master\TariffService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Tarif')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Tarif';

    public string $description = 'Kelola tarif layanan dan riwayat perubahan.';

    #[Url(as: 'service')]
    public string $filterServiceId = '';

    public string $service_id = '';

    public string $amount = '';

    public string $effective_date = '';

    public bool $is_active = true;

    public string $notes = '';

    public function updatingFilterServiceId(): void
    {
        $this->resetPage();
    }

    public function render(TariffService $tariffService, ServiceService $serviceService)
    {
        $filters = [];
        if ($this->filterServiceId !== '') {
            $filters['service_id'] = $this->filterServiceId;
        }

        $detail = null;
        if ($this->detailId) {
            $detail = $tariffService->find($this->detailId);
            $detail->load(['service', 'histories' => fn ($q) => $q->orderByDesc('changed_at')]);
        }

        return view('livewire.master-data.tariffs.index', [
            'records' => $tariffService->list(array_merge($this->tableParams($filters), ['with' => ['service']])),
            'services' => $this->serviceOptions($serviceService),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        $filters = $this->filterServiceId !== '' ? ['service_id' => $this->filterServiceId] : [];

        return app(TariffService::class)->list($this->tableParams($filters));
    }

    /**
     * @return Collection<int, Service>
     */
    protected function serviceOptions(ServiceService $serviceService): Collection
    {
        return $serviceService->list(['per_page' => 100, 'status' => 'active'])->getCollection();
    }

    protected function fillForm(string $id): void
    {
        $record = app(TariffService::class)->find($id);

        $this->service_id = $record->service_id;
        $this->amount = (string) $record->amount;
        $this->effective_date = $record->effective_date?->format('Y-m-d') ?? '';
        $this->is_active = $record->is_active;
        $this->notes = $record->notes ?? '';
    }

    protected function resetFormState(): void
    {
        $this->service_id = $this->filterServiceId;
        $this->amount = '';
        $this->effective_date = now()->format('Y-m-d');
        $this->is_active = true;
        $this->notes = '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'service_id' => $this->service_id,
            'amount' => $this->amount,
            'effective_date' => $this->effective_date,
            'is_active' => $this->is_active,
            'notes' => $this->notes ?: null,
        ];
    }

    public function save(CreateTariffAction $create, UpdateTariffAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateTariffRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Tarif berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreTariffRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Tarif berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteTariffAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Tarif berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleTariffActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status tarif berhasil diubah.');
    }
}
