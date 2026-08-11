<?php

namespace App\Livewire\Tariff;

use App\Actions\Tariff\DetermineTariffAction;
use App\Http\Requests\Tariff\DetermineTariffRequest;
use App\Livewire\Concerns\InteractsWithToast;
use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\ValidatesWithFormRequest;
use App\Models\Master\Tariff;
use App\Services\Tariff\TariffDeterminationService;
use App\Support\Enums\ApplicationStatus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detail Penetapan Tarif')]
class Show extends Component
{
    use InteractsWithToast;
    use ValidatesWithFormRequest;
    use WithPageMeta;

    public string $applicationId;

    public string $title = 'Penetapan Tarif';

    public string $description = 'Tetapkan tarif, rekening tujuan, dan terbitkan invoice.';

    public bool $showDrawer = false;

    public bool $confirming = false;

    public string $tariff_id = '';

    public string $bank_account_id = '';

    public string $final_base_amount = '';

    public string $base_amount = '';

    public string $adjustment_reason = '';

    public string $payment_notes = '';

    /** @var list<array{name: string, amount: string}> */
    public array $additional_fees = [];

    public function mount(string $application): void
    {
        $this->applicationId = $application;
        $record = app(TariffDeterminationService::class)->find($application);
        $this->title = 'Tarif '.$record->displayNumber();

        $defaultTariff = app(TariffDeterminationService::class)
            ->availableTariffs($record->service_id)
            ->first();

        if ($defaultTariff) {
            $this->tariff_id = $defaultTariff->id;
            $this->base_amount = (string) $defaultTariff->amount;
            $this->final_base_amount = (string) $defaultTariff->amount;
        }

        $defaultBank = app(TariffDeterminationService::class)
            ->availableBankAccounts()
            ->first();

        if ($defaultBank) {
            $this->bank_account_id = $defaultBank->id;
        }
    }

    public function render(TariffDeterminationService $service)
    {
        $application = $service->find($this->applicationId);

        $verificationSummary = ($application->service?->requirements ?? collect())
            ->map(function ($requirement) use ($application) {
                $doc = $application->documents->firstWhere('service_requirement_id', $requirement->id);

                return [
                    'name' => $requirement->name,
                    'required' => $requirement->is_required,
                    'status' => $doc?->verification_status?->label() ?? 'Belum diunggah',
                    'color' => $doc?->verification_status?->color() ?? 'warning',
                    'notes' => $doc?->verification_notes,
                ];
            });

        return view('livewire.tariff.show', [
            'application' => $application,
            'verificationSummary' => $verificationSummary,
            'tariffs' => $service->availableTariffs($application->service_id),
            'bankAccounts' => $service->availableBankAccounts(),
            'canDetermine' => $application->status === ApplicationStatus::AwaitingTariff && ! $application->invoice,
            'computedTotal' => $this->computedTotal(),
            'isAdjusted' => abs((float) $this->final_base_amount - (float) $this->base_amount) > 0.009,
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    public function updatedTariffId(string $value): void
    {
        $tariff = Tariff::query()->find($value);
        if (! $tariff) {
            return;
        }

        $this->base_amount = (string) $tariff->amount;
        $this->final_base_amount = (string) $tariff->amount;
        $this->adjustment_reason = '';
    }

    public function openDrawer(): void
    {
        $this->showDrawer = true;
        $this->confirming = false;
    }

    public function closeDrawer(): void
    {
        $this->showDrawer = false;
        $this->confirming = false;
        $this->resetValidation();
    }

    public function addFee(): void
    {
        $this->additional_fees[] = ['name' => '', 'amount' => ''];
    }

    public function removeFee(int $index): void
    {
        unset($this->additional_fees[$index]);
        $this->additional_fees = array_values($this->additional_fees);
    }

    public function prepareConfirm(): void
    {
        $payload = $this->formPayload();
        $this->validateFormRequest(DetermineTariffRequest::class, $payload);
        $this->confirming = true;
    }

    public function submit(DetermineTariffAction $action): void
    {
        $payload = $this->formPayload();
        $validated = $this->validateFormRequest(DetermineTariffRequest::class, $payload);

        $invoice = $action->execute($this->applicationId, $validated);

        $this->toastSuccess('Tarif ditetapkan. Invoice '.$invoice->invoice_number.' telah dibuat.');
        $this->closeDrawer();
        $this->title = 'Tarif '.app(TariffDeterminationService::class)->find($this->applicationId)->displayNumber();
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(): array
    {
        return [
            'tariff_id' => $this->tariff_id,
            'bank_account_id' => $this->bank_account_id,
            'base_amount' => (float) $this->base_amount,
            'final_base_amount' => (float) $this->final_base_amount,
            'adjustment_reason' => $this->adjustment_reason ?: null,
            'additional_fees' => collect($this->additional_fees)
                ->filter(fn ($row) => filled($row['name'] ?? null) || filled($row['amount'] ?? null))
                ->values()
                ->all(),
            'payment_notes' => $this->payment_notes ?: null,
        ];
    }

    protected function computedTotal(): float
    {
        $base = (float) $this->final_base_amount;
        $extra = collect($this->additional_fees)->sum(fn ($row) => (float) ($row['amount'] ?? 0));

        return round($base + $extra, 2);
    }
}
