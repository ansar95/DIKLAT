<?php

namespace App\Livewire\Magang\Pembayaran;

use App\Livewire\Concerns\WithPageMeta;
use App\Livewire\MasterData\Concerns\InteractsWithMasterTable;
use App\Models\Magang\MagangTagihan;
use App\Models\Master\Campus;
use App\Services\Magang\MagangPaymentService;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Verifikasi Pembayaran Magang')]
class Index extends Component
{
    use InteractsWithMasterTable;
    use WithPageMeta;

    public string $title = 'Verifikasi Pembayaran';

    public string $description = 'Verifikasi bukti pembayaran tagihan peserta magang.';

    #[Url]
    public string $campus_id = '';

    #[Url(as: 'dari')]
    public string $date_from = '';

    #[Url(as: 'sampai')]
    public string $date_to = '';

    #[Url(as: 'min')]
    public string $amount_min = '';

    #[Url(as: 'maks')]
    public string $amount_max = '';

    public function mount(): void
    {
        Gate::authorize('viewPayments', MagangTagihan::class);

        $this->status = $this->status !== '' ? $this->status : MagangTagihanStatus::AwaitingVerification->value;
        $this->sort = 'updated_at';
        $this->direction = 'desc';
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['campus_id', 'date_from', 'date_to', 'amount_min', 'amount_max'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $value = MagangTagihanStatus::tryFrom($status);
        $this->status = $value && $value !== MagangTagihanStatus::Cancelled ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'campus_id', 'date_from', 'date_to', 'amount_min', 'amount_max');
        $this->resetPage();
    }

    public function render(MagangPaymentService $service)
    {
        $counts = $service->statusCounts(array_merge($this->filters(), ['search' => $this->search]));

        return view('livewire.magang.pembayaran.index', [
            'records' => $this->records(),
            'counts' => $counts,
            'totalCount' => (int) $counts->sum(),
            'statuses' => MagangTagihanStatus::paymentStatuses(),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
        ])->layout('components.layouts.app', ['title' => $this->title]);
    }

    protected function records(): LengthAwarePaginator
    {
        return app(MagangPaymentService::class)->list($this->tableParams($this->filters()));
    }

    protected function fillForm(string $id): void {}

    protected function resetFormState(): void {}

    /**
     * @return array<string, mixed>
     */
    protected function filters(): array
    {
        return array_filter([
            'campus_id' => $this->campus_id,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'amount_min' => is_numeric($this->amount_min) ? $this->amount_min : '',
            'amount_max' => is_numeric($this->amount_max) ? $this->amount_max : '',
        ], fn ($value) => $value !== '');
    }
}
