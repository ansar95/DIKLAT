<?php

namespace App\Livewire\Approvals;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Services\Approval\ApprovalService;
use App\Support\Enums\IssuedLetterStatus;
use App\Support\Enums\LetterType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Arsip Surat')]
class Archive extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Arsip Surat';

    public string $description = 'Arsip surat izin dan surat keterangan selesai yang telah diterbitkan.';

    public string $letter_type = '';

    public function mount(): void
    {
        $this->sort = 'issued_at';
        $this->direction = 'desc';
    }

    public function updatingLetterType(): void
    {
        $this->resetPage();
    }

    public function render(ApprovalService $service)
    {
        return view('livewire.approvals.archive', [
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
    }

    public function resend(string $letterId): void
    {
        try {
            app(ApprovalService::class)->resendLetterEmail($letterId);
            $this->toastSuccess('Email surat berhasil dikirim ulang.');
        } catch (\Throwable $e) {
            $this->toastError($e->getMessage());
        }
    }
}
