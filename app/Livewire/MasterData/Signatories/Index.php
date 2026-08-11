<?php

namespace App\Livewire\MasterData\Signatories;

use App\Actions\Master\Signatory\CreateSignatoryAction;
use App\Actions\Master\Signatory\DeleteSignatoryAction;
use App\Actions\Master\Signatory\ToggleSignatoryActiveAction;
use App\Actions\Master\Signatory\UpdateSignatoryAction;
use App\Http\Requests\Master\StoreSignatoryRequest;
use App\Http\Requests\Master\UpdateSignatoryRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\SignatoryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Penandatangan')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithFileUploads;
    use WithPageMeta;

    public string $title = 'Penandatangan';

    public string $description = 'Kelola pejabat penandatangan surat izin.';

    public string $name = '';

    public string $nip = '';

    public string $position = '';

    public string $signature_path = '';

    public string $stamp_path = '';

    public bool $is_active = true;

    public string $valid_from = '';

    public string $valid_until = '';

    public $signatureFile = null;

    public $stampFile = null;

    public function render(SignatoryService $signatoryService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $signatoryService->find($this->detailId);
        }

        return view('livewire.master-data.signatories.index', [
            'records' => $signatoryService->list($this->tableParams()),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(SignatoryService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(SignatoryService::class)->find($id);

        $this->name = $record->name;
        $this->nip = $record->nip ?? '';
        $this->position = $record->position;
        $this->signature_path = $record->signature_path ?? '';
        $this->stamp_path = $record->stamp_path ?? '';
        $this->is_active = $record->is_active;
        $this->valid_from = $record->valid_from?->format('Y-m-d') ?? '';
        $this->valid_until = $record->valid_until?->format('Y-m-d') ?? '';
        $this->signatureFile = null;
        $this->stampFile = null;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->nip = '';
        $this->position = '';
        $this->signature_path = '';
        $this->stamp_path = '';
        $this->is_active = true;
        $this->valid_from = '';
        $this->valid_until = '';
        $this->signatureFile = null;
        $this->stampFile = null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        $data = [
            'name' => $this->name,
            'nip' => $this->nip ?: null,
            'position' => $this->position,
            'is_active' => $this->is_active,
            'valid_from' => $this->valid_from ?: null,
            'valid_until' => $this->valid_until ?: null,
        ];

        if ($this->signatureFile) {
            $data['signature_path'] = $this->signatureFile->store('signatures', 'public');
        } elseif ($this->signature_path) {
            $data['signature_path'] = $this->signature_path;
        }

        if ($this->stampFile) {
            $data['stamp_path'] = $this->stampFile->store('stamps', 'public');
        } elseif ($this->stamp_path) {
            $data['stamp_path'] = $this->stamp_path;
        }

        return $data;
    }

    public function save(CreateSignatoryAction $create, UpdateSignatoryAction $update): void
    {
        if ($this->signatureFile || $this->stampFile) {
            $this->validate([
                'signatureFile' => 'nullable|image|max:2048',
                'stampFile' => 'nullable|image|max:2048',
            ]);
        }

        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateSignatoryRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Penandatangan berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreSignatoryRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Penandatangan berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteSignatoryAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Penandatangan berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleSignatoryActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status penandatangan berhasil diubah.');
    }
}
