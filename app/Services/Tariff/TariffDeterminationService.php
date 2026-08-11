<?php

namespace App\Services\Tariff;

use App\DTOs\Tariff\TariffDeterminationData;
use App\Events\Tariff\InvoiceCreated;
use App\Events\Tariff\TariffDetermined;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Master\BankAccount;
use App\Models\Master\Tariff;
use App\Repositories\TariffDeterminationRepository;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\ApplicationStatus;
use App\Support\Enums\InvoiceStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TariffDeterminationService extends BaseService
{
    public function __construct(
        protected TariffDeterminationRepository $repository,
        protected ApplicationAuditService $auditService,
        protected InvoiceNumberGenerator $invoiceNumberGenerator,
        protected ApplicationMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        $params['with'] = [
            'applicant',
            'service',
            'invoice',
        ];

        return $this->repository->paginateFiltered($params);
    }

    public function find(string $id): Application
    {
        return $this->repository->findDetailed($id);
    }

    public function determine(string $applicationId, TariffDeterminationData $data): Invoice
    {
        return DB::transaction(function () use ($applicationId, $data) {
            /** @var Application $application */
            $application = $this->repository->findDetailed($applicationId);

            if ($application->status !== ApplicationStatus::AwaitingTariff) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permohonan berstatus Menunggu Penetapan Tarif yang dapat diproses.',
                ]);
            }

            if ($application->invoice) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice untuk permohonan ini sudah dibuat.',
                ]);
            }

            /** @var Tariff $tariff */
            $tariff = Tariff::query()
                ->active()
                ->whereKey($data->tariff_id)
                ->where('service_id', $application->service_id)
                ->firstOrFail();

            /** @var BankAccount $bank */
            $bank = BankAccount::query()
                ->active()
                ->whereKey($data->bank_account_id)
                ->firstOrFail();

            $baseAmount = (float) $tariff->amount;
            $finalBase = round($data->final_base_amount, 2);
            $adjusted = abs($finalBase - $baseAmount) > 0.009;

            if ($adjusted && blank($data->adjustment_reason)) {
                throw ValidationException::withMessages([
                    'adjustment_reason' => 'Alasan perubahan nominal wajib diisi jika nominal diubah.',
                ]);
            }

            if ($finalBase < 0) {
                throw ValidationException::withMessages([
                    'final_base_amount' => 'Nominal tidak boleh negatif.',
                ]);
            }

            foreach ($data->additional_fees as $index => $fee) {
                if ((float) $fee['amount'] < 0) {
                    throw ValidationException::withMessages([
                        "additional_fees.{$index}.amount" => 'Biaya tambahan tidak boleh negatif.',
                    ]);
                }
            }

            $additionalTotal = $data->additionalTotal();
            $total = $data->totalAmount();
            $invoiceNumber = $this->invoiceNumberGenerator->generate();
            $dueDays = (int) config('diklat.invoice.payment_due_days', 7);

            /** @var Invoice $invoice */
            $invoice = Invoice::query()->create([
                'application_id' => $application->id,
                'invoice_number' => $invoiceNumber,
                'tariff_id' => $tariff->id,
                'bank_account_id' => $bank->id,
                'base_amount' => $baseAmount,
                'final_base_amount' => $finalBase,
                'amount_adjusted' => $adjusted,
                'adjustment_reason' => $adjusted ? $data->adjustment_reason : null,
                'additional_fees' => $data->additional_fees,
                'additional_total' => $additionalTotal,
                'total_amount' => $total,
                'payment_notes' => $data->payment_notes,
                'status' => InvoiceStatus::Unpaid->value,
                'issued_at' => now(),
                'due_at' => now()->addDays($dueDays)->endOfDay(),
                'issued_by' => Auth::id(),
            ]);

            $this->auditService->record(
                $application,
                ApplicationActivityType::TariffSet,
                'Tarif ditetapkan sebesar Rp '.number_format($total, 0, ',', '.').'.',
                null,
                [
                    'tariff_id' => $tariff->id,
                    'base_amount' => $baseAmount,
                    'final_base_amount' => $finalBase,
                    'total_amount' => $total,
                ],
            );

            if ($adjusted) {
                $this->auditService->record(
                    $application,
                    ApplicationActivityType::TariffAmountAdjusted,
                    'Nominal diubah dari Rp '.number_format($baseAmount, 0, ',', '.')
                        .' menjadi Rp '.number_format($finalBase, 0, ',', '.')
                        .'. Alasan: '.$data->adjustment_reason,
                    ['amount' => $baseAmount],
                    ['amount' => $finalBase, 'reason' => $data->adjustment_reason],
                );
            }

            $this->auditService->record(
                $application,
                ApplicationActivityType::BankAccountSelected,
                'Rekening tujuan: '.$bank->bank_name.' — '.$bank->account_number.' a.n. '.$bank->account_holder,
                null,
                ['bank_account_id' => $bank->id],
            );

            $this->auditService->record(
                $application,
                ApplicationActivityType::InvoiceCreated,
                'Invoice '.$invoiceNumber.' dibuat. Status invoice: Belum Dibayar.',
                null,
                [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoiceNumber,
                    'due_at' => $invoice->due_at?->toIso8601String(),
                ],
            );

            $oldStatus = $application->status;
            $application->update([
                'status' => ApplicationStatus::AwaitingPayment->value,
            ]);

            $application = $application->fresh(['applicant', 'service', 'invoice.bankAccount', 'invoice.tariff']);

            $this->auditService->record(
                $application,
                ApplicationActivityType::StatusChanged,
                'Status berubah dari '.($oldStatus?->label() ?? '-').' menjadi Menunggu Pembayaran.',
                ['status' => $oldStatus?->value],
                ['status' => ApplicationStatus::AwaitingPayment->value],
            );

            event(new TariffDetermined($application, $invoice));
            event(new InvoiceCreated($application, $invoice));

            $this->mailNotifier->sendInvoiceIssued($application, $invoice);

            $this->auditService->record(
                $application,
                ApplicationActivityType::InvoiceEmailSent,
                'Email pemberitahuan invoice dikirim ke '.$application->applicant?->email.'.',
            );

            return $invoice->fresh(['tariff', 'bankAccount', 'application.applicant', 'application.service']);
        });
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Application>
     */
    public function forExport(array $params = []): Collection
    {
        return $this->repository->exportQuery($params);
    }

    /**
     * @return Collection<int, Tariff>
     */
    public function availableTariffs(string $serviceId): Collection
    {
        return Tariff::query()
            ->active()
            ->where('service_id', $serviceId)
            ->whereDate('effective_date', '<=', now()->toDateString())
            ->orderByDesc('effective_date')
            ->get();
    }

    /**
     * @return Collection<int, BankAccount>
     */
    public function availableBankAccounts(): Collection
    {
        return BankAccount::query()
            ->active()
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();
    }
}
