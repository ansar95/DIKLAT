<?php

namespace App\Livewire\Letters;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\IssuedLetter;
use App\Services\Approval\ApprovalService;
use App\Support\Enums\IssuedLetterStatus;
use App\Support\Enums\LetterType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Surat Saya')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Surat Saya';

    public string $description = 'Unduh surat izin dan surat keterangan selesai yang telah diterbitkan untuk pengajuan Anda.';

    public string $letter_type = '';

    public function updatingLetterType(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        Gate::authorize('viewAny', IssuedLetter::class);

        $this->sort = 'issued_at';
        $this->direction = 'desc';
    }

    public function render(ApprovalService $service)
    {
        return view('livewire.letters.index', [
            'records' => $service->listLetters($this->listParams()),
            'statusOptions' => collect(IssuedLetterStatus::cases())
                ->map(fn (IssuedLetterStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->all(),
            'letterTypes' => LetterType::cases(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(ApprovalService::class)->listLetters($this->listParams());
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    /**
     * @return array<string, mixed>
     */
    protected function listParams(): array
    {
        return array_merge($this->tableParams(), [
            'letter_type' => $this->letter_type ?: null,
        ]);
    }

    public function download(string $letterId): ?StreamedResponse
    {
        try {
            $letter = app(ApprovalService::class)->markLetterDownloaded($letterId);
            $disk = config('diklat.letter.disk', 'public');

            if (! Storage::disk($disk)->exists($letter->pdf_path)) {
                $this->toastError('File PDF surat tidak ditemukan.');

                return null;
            }

            return Storage::disk($disk)->download(
                $letter->pdf_path,
                'Surat-'.str_replace('/', '-', $letter->letter_number).'.pdf',
            );
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());

            return null;
        }
    }
}
