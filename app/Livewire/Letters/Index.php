<?php

namespace App\Livewire\Letters;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Services\Approval\ApprovalService;
use App\Support\Enums\IssuedLetterStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Surat Izin')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Surat Izin';

    public string $description = 'Unduh surat izin yang telah diterbitkan untuk pengajuan Anda.';

    public function mount(): void
    {
        Gate::authorize('viewAny', \App\Models\IssuedLetter::class);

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
        return $this->tableParams();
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
