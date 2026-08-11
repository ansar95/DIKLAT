<?php

namespace App\Livewire\MasterData\LetterTemplates;

use App\Actions\Master\LetterTemplate\DeleteLetterTemplateAction;
use App\Actions\Master\LetterTemplate\ToggleLetterTemplateActiveAction;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Service;
use App\Services\Master\LetterTemplateService;
use App\Services\Master\ServiceService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Template Surat')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Template Surat';

    public string $description = 'Kelola template dokumen surat izin dengan editor mirip Word.';

    public string $service_id = '';

    public string $name = '';

    public string $body = '';

    public string $version = '1.0';

    public bool $is_active = true;

    public function render(LetterTemplateService $letterTemplateService, ServiceService $serviceService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $letterTemplateService->find($this->detailId);
            $detail->load('service');
        }

        return view('livewire.master-data.letter-templates.index', [
            'records' => $letterTemplateService->list(array_merge($this->tableParams(), ['with' => ['service']])),
            'services' => $this->serviceOptions($serviceService),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(LetterTemplateService::class)->list($this->tableParams());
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
        $record = app(LetterTemplateService::class)->find($id);

        $this->service_id = $record->service_id ?? '';
        $this->name = $record->name;
        $this->body = $record->body;
        $this->version = $record->version ?? '1.0';
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->service_id = '';
        $this->name = '';
        $this->body = '';
        $this->version = '1.0';
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'service_id' => $this->service_id ?: null,
            'name' => $this->name,
            'body' => $this->body,
            'version' => $this->version,
            'is_active' => $this->is_active,
        ];
    }

    public function openCreate(): void
    {
        $this->redirect(route('master-data.letter-templates.create'), navigate: true);
    }

    public function openEdit(string $id): void
    {
        $this->redirect(route('master-data.letter-templates.edit', $id), navigate: true);
    }

    public function save(): void
    {
        $this->redirect(route('master-data.letter-templates.create'), navigate: true);
    }

    public function delete(DeleteLetterTemplateAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Template surat berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleLetterTemplateActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status template surat berhasil diubah.');
    }
}
