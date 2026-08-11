<?php

namespace App\Livewire\MasterData\EmailTemplates;

use App\Actions\Master\EmailTemplate\CreateEmailTemplateAction;
use App\Actions\Master\EmailTemplate\DeleteEmailTemplateAction;
use App\Actions\Master\EmailTemplate\ToggleEmailTemplateActiveAction;
use App\Actions\Master\EmailTemplate\UpdateEmailTemplateAction;
use App\Http\Requests\Master\StoreEmailTemplateRequest;
use App\Http\Requests\Master\UpdateEmailTemplateRequest;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Services\Master\EmailTemplateService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Template Email')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Template Email';

    public string $description = 'Kelola template notifikasi email sistem.';

    public string $name = '';

    public string $code = '';

    public string $subject = '';

    public string $body = '';

    public bool $is_active = true;

    public function render(EmailTemplateService $emailTemplateService)
    {
        $detail = null;
        if ($this->detailId) {
            $detail = $emailTemplateService->find($this->detailId);
        }

        return view('livewire.master-data.email-templates.index', [
            'records' => $emailTemplateService->list($this->tableParams()),
            'detail' => $detail,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(EmailTemplateService::class)->list($this->tableParams());
    }

    protected function fillForm(string $id): void
    {
        $record = app(EmailTemplateService::class)->find($id);

        $this->name = $record->name;
        $this->code = $record->code;
        $this->subject = $record->subject;
        $this->body = $record->body;
        $this->is_active = $record->is_active;
    }

    protected function resetFormState(): void
    {
        $this->name = '';
        $this->code = '';
        $this->subject = '';
        $this->body = '';
        $this->is_active = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'subject' => $this->subject,
            'body' => $this->body,
            'is_active' => $this->is_active,
        ];
    }

    public function save(CreateEmailTemplateAction $create, UpdateEmailTemplateAction $update): void
    {
        $data = $this->formData();

        if ($this->editingId) {
            $validated = $this->validateFormRequest(UpdateEmailTemplateRequest::class, array_merge($data, ['id' => $this->editingId]));
            $update->execute($this->editingId, $validated);
            $this->toastSuccess('Template email berhasil diperbarui.');
        } else {
            $validated = $this->validateFormRequest(StoreEmailTemplateRequest::class, $data);
            $create->execute($validated);
            $this->toastSuccess('Template email berhasil ditambahkan.');
        }

        $this->closePanels();
    }

    public function delete(DeleteEmailTemplateAction $delete): void
    {
        if (! $this->deletingId) {
            return;
        }

        $delete->execute($this->deletingId);
        $this->toastSuccess('Template email berhasil dihapus.');
        $this->closePanels();
    }

    public function toggleActive(string $id, ToggleEmailTemplateActiveAction $toggle): void
    {
        $toggle->execute($id);
        $this->toastSuccess('Status template email berhasil diubah.');
    }
}
