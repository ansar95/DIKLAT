<?php

namespace App\Livewire\MasterData\LetterTemplates;

use App\Actions\Master\LetterTemplate\CreateLetterTemplateAction;
use App\Http\Requests\Master\StoreLetterTemplateRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Livewire\MasterData\LetterTemplates\Concerns\HasLetterTemplateEditor;
use App\Services\Master\ServiceService;
use App\Support\Enums\LetterType;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

#[Layout('components.layouts.app')]
#[Title('Tambah Template Surat')]
class Create extends Component
{
    use HasLetterTemplateEditor;
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $title = 'Tambah Template Surat';

    public string $description = 'Buat template baru dengan editor mirip Word. Placeholder akan terisi otomatis saat surat diterbitkan.';

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('master_data.view') || auth()->user()?->isSuperAdmin(), 403);

        $this->body = $this->defaultBody();
        $this->refreshPreview();
    }

    public function render(ServiceService $serviceService)
    {
        return view('livewire.master-data.letter-templates.edit', [
            'services' => $serviceService->list(['per_page' => 100, 'status' => 'active'])->getCollection(),
            'placeholders' => $this->placeholders(),
            'letterTypes' => LetterType::cases(),
            'mode' => 'create',
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function save(CreateLetterTemplateAction $create): void
    {
        $this->assertCanManageTemplates();

        try {
            $validated = $this->validateFormRequest(StoreLetterTemplateRequest::class, $this->formPayload());
            $record = $create->execute($validated);
            $this->toastSuccess('Template surat berhasil ditambahkan.');
            $this->redirect(route('master-data.letter-templates.edit', $record->id), navigate: true);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->toastError('Gagal menyimpan template: '.$e->getMessage());
        }
    }
}
