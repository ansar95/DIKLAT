<?php

namespace App\Livewire\MasterData\BankAccounts;

use App\Actions\Master\BankAccount\CreateBankAccountAction;
use App\Actions\Master\BankAccount\DeleteBankAccountAction;
use App\Actions\Master\BankAccount\ToggleBankAccountActiveAction;
use App\Actions\Master\BankAccount\UpdateBankAccountAction;
use App\Http\Requests\Master\StoreBankAccountRequest;
use App\Http\Requests\Master\UpdateBankAccountRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\BankAccountService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Rekening Bank')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Rekening Bank';

    public string $description = 'Kelola rekening pembayaran DIKLAT.';

    public string $bank_name = '';

    public string $account_number = '';

    public string $account_holder = '';

    public string $branch = '';

    public bool $is_default = false;

    public bool $is_active = true;

    public function render(BankAccountService $bankAccountService)
    {
        return view('livewire.master-data.bank-accounts.index', [
            'records' => $bankAccountService->list($this->tableParams()),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(BankAccountService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(BankAccountService::class)->find($id);

        $this->bank_name = $record->bank_name;
        $this->account_number = $record->account_number;
        $this->account_holder = $record->account_holder;
        $this->branch = $record->branch ?? '';
        $this->is_default = $record->is_default;
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->bank_name = '';
        $this->account_number = '';
        $this->account_holder = '';
        $this->branch = '';
        $this->is_default = false;
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
            'branch' => $this->branch ?: null,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
        ];
    }

    public function save(CreateBankAccountAction $create, UpdateBankAccountAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateBankAccountRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Rekening bank berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreBankAccountRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Rekening bank berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteBankAccountAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Rekening bank berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleBankAccountActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status rekening bank berhasil diubah.');
    }
}
