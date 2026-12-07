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
use App\Models\Master\BankAccount;
use App\Models\Master\Service;
use App\Services\Master\ServiceService;
use App\Services\Master\TariffService;
use App\Support\Enums\TariffCategory;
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

    #[Url(as: 'kategori')]
    public string $filterCategory = '';

    public string $category = 'application';

    public string $service_id = '';

    public string $code = '';

    public string $name = '';

    public string $amount = '';

    public string $bank_account_id = '';

    public string $effective_date = '';

    public string $end_date = '';

    public bool $is_active = true;

    public string $notes = '';

    public function updatingFilterServiceId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCategory(): void
    {
        $this->resetPage();
    }

    public function render(TariffService $tariffService, ServiceService $serviceService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $tariffService->find($this->detailId);
            $detail->load(['service', 'bankAccount', 'histories' => fn ($q) => $q->orderByDesc('changed_at')]);
        }

        return view('livewire.master-data.tariffs.index', [
            'records' => $tariffService->list(array_merge($this->tableParams($this->filters()), ['with' => ['service', 'bankAccount']])),
            'services' => $this->serviceOptions($serviceService),
            'bankAccounts' => BankAccount::query()->active()->orderByDesc('is_default')->orderBy('bank_name')->get(),
            'categories' => TariffCategory::cases(),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(TariffService::class)->list($this->tableParams($this->filters()));
    }

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        return array_filter([
            'service_id' => $this->filterServiceId,
            'category' => TariffCategory::tryFrom($this->filterCategory)?->value ?? '',
        ], fn ($value) => $value !== '');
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

        $this->category = $record->category?->value ?? TariffCategory::Application->value;
        $this->service_id = $record->service_id ?? '';
        $this->code = $record->code ?? '';
        $this->name = $record->name ?? '';
        $this->amount = (string) $record->amount;
        $this->bank_account_id = $record->bank_account_id ?? '';
        $this->effective_date = $record->effective_date?->format('Y-m-d') ?? '';
        $this->end_date = $record->end_date?->format('Y-m-d') ?? '';
        $this->is_active = $record->is_active;
        $this->notes = $record->notes ?? '';
    }

    protected function resetFormState(): void
    {
        $this->category = TariffCategory::tryFrom($this->filterCategory)?->value ?? TariffCategory::Application->value;
        $this->service_id = $this->filterServiceId;
        $this->code = '';
        $this->name = '';
        $this->amount = '';
        $this->bank_account_id = (string) (BankAccount::query()->active()->where('is_default', true)->value('id') ?? '');
        $this->effective_date = now()->format('Y-m-d');
        $this->end_date = '';
        $this->is_active = true;
        $this->notes = '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        $internship = $this->category === TariffCategory::Internship->value;

        return [
            'category' => $this->category,
            'service_id' => $internship ? null : ($this->service_id ?: null),
            'code' => $this->code !== '' ? strtoupper(trim($this->code)) : null,
            'name' => $this->name !== '' ? trim($this->name) : null,
            'amount' => $this->amount,
            'bank_account_id' => $this->bank_account_id ?: null,
            'effective_date' => $this->effective_date,
            'end_date' => $this->end_date ?: null,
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
