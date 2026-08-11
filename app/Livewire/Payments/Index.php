<?php

namespace App\Livewire\Payments;

use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Services\Payment\PaymentService;
use App\Support\Enums\InvoiceStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Pembayaran')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use InteractsWithToast;
    use WithPageMeta;

    public string $title = 'Menunggu Pembayaran';

    public string $description = 'Daftar invoice yang menunggu unggahan bukti pembayaran.';

    public function mount(): void
    {
        $this->sort = 'due_at';
        $this->direction = 'asc';
        $this->applyRoutePresets();
    }

    public function render(PaymentService $service)
    {
        return view('livewire.payments.index', [
            'records' => $service->listAwaiting($this->listParams()),
            'statusOptions' => [
                ['value' => InvoiceStatus::Unpaid->value, 'label' => InvoiceStatus::Unpaid->label()],
                ['value' => InvoiceStatus::AwaitingPaymentVerification->value, 'label' => InvoiceStatus::AwaitingPaymentVerification->label()],
            ],
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(PaymentService::class)->listAwaiting($this->listParams());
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

    protected function applyRoutePresets(): void
    {
        $name = (string) request()->route()?->getName();

        $this->title = match ($name) {
            'payments.index', 'payments.awaiting' => 'Menunggu Pembayaran',
            default => 'Pembayaran',
        };

        $this->description = match ($name) {
            'payments.index', 'payments.awaiting' => 'Invoice yang belum dibayar atau menunggu verifikasi bukti pembayaran.',
            default => 'Kelola unggahan bukti pembayaran pemohon.',
        };
    }
}
