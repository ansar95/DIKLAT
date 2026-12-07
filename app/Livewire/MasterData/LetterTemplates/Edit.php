<?php

namespace App\Livewire\MasterData\LetterTemplates;

use App\Actions\Master\LetterTemplate\UpdateLetterTemplateAction;
use App\Http\Requests\Master\UpdateLetterTemplateRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Livewire\MasterData\LetterTemplates\Concerns\HasLetterTemplateEditor;
use App\Services\Master\LetterTemplateService;
use App\Services\Master\ServiceService;
use App\Support\Enums\LetterType;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

#[Layout('components.layouts.app')]
#[Title('Edit Template Surat')]
class Edit extends Component
{
    use HasLetterTemplateEditor;
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $templateId;

    public string $title = 'Edit Template Surat';

    public string $description = 'Edit isi surat seperti di Word. Gunakan toolbar untuk format teks, lalu klik placeholder untuk menyisipkan data otomatis.';

    public function mount(string $template): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('master_data.view') || auth()->user()?->isSuperAdmin(), 403);

        $this->templateId = $template;
        $record = app(LetterTemplateService::class)->find($template);
        $this->title = 'Edit: '.$record->name;
        $this->service_id = (string) ($record->service_id ?? '');
        $this->letter_type = $record->letter_type?->value ?? LetterType::Permit->value;
        $this->name = (string) $record->name;
        $this->body = (string) $record->body;
        $this->version = (string) ($record->version ?? '1.0');
        $this->is_active = (bool) $record->is_active;
        $this->refreshPreview();
    }

    public function render(ServiceService $serviceService)
    {
        return view('livewire.master-data.letter-templates.edit', [
            'services' => $serviceService->list(['per_page' => 100, 'status' => 'active'])->getCollection(),
            'placeholders' => $this->placeholders(),
            'letterTypes' => LetterType::cases(),
            'mode' => 'edit',
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function save(UpdateLetterTemplateAction $update): void
    {
        $this->assertCanManageTemplates();

        try {
            $validated = $this->validateFormRequest(UpdateLetterTemplateRequest::class, array_merge(
                $this->formPayload(),
                ['id' => $this->templateId],
            ));

            $update->execute($this->templateId, $validated);
            $this->toastSuccess('Template surat berhasil disimpan.');
            $this->refreshPreview();
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->toastError('Gagal menyimpan template: '.$e->getMessage());
        }
    }
}
