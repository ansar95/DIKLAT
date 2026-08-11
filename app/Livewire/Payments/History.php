<?php

namespace App\Livewire\Payments;

use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Services\Payment\PaymentService;
use App\Support\Enums\PaymentSubmissionStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Riwayat Pembayaran')]
class History extends Component
{
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Riwayat Pembayaran';

    public string $description = 'Daftar pembayaran yang pernah diunggah oleh pemohon.';

    public function mount(): void
    {
        $this->sort = 'submitted_at';
        $this->direction = 'desc';
    }

    public function render(PaymentService $service)
    {
        return view('livewire.payments.history', [
            'records' => $service->listHistory($this->listParams()),
            'statusOptions' => collect(PaymentSubmissionStatus::cases())
                ->map(fn (PaymentSubmissionStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->all(),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(PaymentService::class)->listHistory($this->listParams());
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
}
