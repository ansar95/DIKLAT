<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangPesertaRepositoryInterface;
use App\Contracts\Repositories\MagangTagihanRepositoryInterface;
use App\DTOs\Magang\MagangTariffDeterminationData;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangTagihan;
use App\Models\Master\BankAccount;
use App\Models\Master\Tariff;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Penetapan tarif magang dan penerbitan invoice.
 *
 * Nominal, kode/nama tarif, dan rekening disalin (snapshot) ke tagihan saat penetapan.
 * Perubahan tarif sebelum pembayaran dilakukan dengan membatalkan invoice lama lalu menetapkan ulang.
 */
class MagangTariffService extends BaseService
{
    use RunsAfterCommit;

    public function __construct(
        protected MagangTagihanRepositoryInterface $repository,
        protected MagangPesertaRepositoryInterface $pesertaRepository,
        protected MagangInvoiceNumberGenerator $invoiceNumbers,
        protected MagangHistoryRecorder $history,
        protected MagangMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginateTariffCandidates($params);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{pending: int, determined: int}
     */
    public function counts(array $filters = []): array
    {
        return $this->repository->tariffCounts($filters);
    }

    public function find(string $tagihanId): MagangTagihan
    {
        return $this->repository->findDetailed($tagihanId);
    }

    public function findPeserta(string $pesertaId): MagangPeserta
    {
        return MagangPeserta::query()
            ->with(['suratMasuk.campus', 'educationLevel', 'studyProgram', 'verifier', 'tagihanAktif'])
            ->findOrFail($pesertaId);
    }

    /**
     * Tarif kategori Magang yang aktif dan berlaku hari ini.
     *
     * @return Collection<int, Tariff>
     */
    public function availableTariffs(): Collection
    {
        return Tariff::query()
            ->internship()
            ->active()
            ->effective()
            ->with('bankAccount')
            ->orderBy('name')
            ->get();
    }

    public function determine(string $pesertaId, MagangTariffDeterminationData $data): MagangTagihan
    {
        if ($data->override && ! Gate::allows('override', MagangTagihan::class)) {
            throw new AuthorizationException('Anda tidak berwenang mengubah nominal tarif.');
        }

        return $this->transaction(function () use ($pesertaId, $data) {
            $peserta = $this->pesertaRepository->lockForUpdate($pesertaId);

            if ($peserta->status !== MagangPesertaStatus::Verified) {
                throw ValidationException::withMessages([
                    'tariff_id' => 'Tarif hanya dapat ditetapkan untuk peserta yang Lolos Verifikasi.',
                ]);
            }

            $hasActive = MagangTagihan::query()
                ->where('peserta_id', $peserta->id)
                ->active()
                ->lockForUpdate()
                ->exists();

            if ($hasActive) {
                throw ValidationException::withMessages([
                    'tariff_id' => 'Tarif peserta ini sudah ditetapkan. Batalkan invoice yang berlaku terlebih dahulu untuk menetapkan ulang.',
                ]);
            }

            $tariff = $this->resolveTariff($data->tariffId);
            $bank = $this->resolveBankAccount($tariff);
            [$amount, $overridden] = $this->resolveAmount($tariff, $data);

            $tagihan = MagangTagihan::query()->create([
                'peserta_id' => $peserta->id,
                'invoice_number' => $this->invoiceNumbers->generate(),
                'tariff_id' => $tariff->id,
                'tariff_code' => $tariff->code,
                'tariff_name' => $tariff->name ?: 'Tarif Magang',
                'master_amount' => $tariff->amount,
                'amount' => $amount,
                'amount_overridden' => $overridden,
                'override_reason' => $overridden ? $data->overrideReason : null,
                'overridden_by' => $overridden ? Auth::id() : null,
                'overridden_at' => $overridden ? now() : null,
                'bank_account_id' => $bank->id,
                'bank_name' => $bank->bank_name,
                'account_number' => $bank->account_number,
                'account_holder' => $bank->account_holder,
                'status' => MagangTagihanStatus::Unpaid->value,
                'notes' => $data->notes,
                'issued_at' => now(),
                'due_date' => now()->addDays(max(0, (int) config('diklat.magang.invoice.payment_due_days', 7)))->toDateString(),
                'determined_by' => Auth::id(),
            ]);

            $this->history->record(
                $peserta,
                MagangHistoryEvent::TariffDetermined,
                collect([$tariff->code, $tariff->name])->filter()->implode(' – '),
                notes: collect([
                    'Nominal: '.MagangTagihan::rupiah($amount),
                    $overridden ? 'Override dari '.MagangTagihan::rupiah($tariff->amount).'. Alasan: '.$data->overrideReason : null,
                    $data->notes,
                ])->filter()->implode("\n"),
                tagihanId: $tagihan->id,
            );

            $this->history->record(
                $peserta,
                MagangHistoryEvent::InvoiceIssued,
                $tagihan->invoice_number,
                newStatus: MagangTagihanStatus::Unpaid->value,
                notes: 'Jatuh tempo: '.$tagihan->due_date?->translatedFormat('d F Y'),
                tagihanId: $tagihan->id,
            );

            $tagihanId = $tagihan->id;
            $this->afterCommit(fn () => $this->notify($tagihanId, 'tariff'));
            $this->afterCommit(fn () => $this->notify($tagihanId, 'invoice'));

            return $tagihan;
        }, 'Tarif magang ditetapkan', ['peserta_id' => $pesertaId, 'override' => $data->override]);
    }

    /**
     * Batalkan invoice yang belum lunas agar tarif dapat ditetapkan ulang. Histori pembayaran tetap tersimpan.
     */
    public function cancel(string $tagihanId, string $reason): MagangTagihan
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return $this->transaction(function () use ($tagihanId, $reason) {
            $tagihan = $this->repository->lockForUpdate($tagihanId);

            if (! $tagihan->isCancellable()) {
                throw ValidationException::withMessages([
                    'reason' => 'Invoice dengan status "'.$tagihan->status->label().'" tidak dapat dibatalkan.',
                ]);
            }

            $previous = $tagihan->status;

            $tagihan->update([
                'status' => MagangTagihanStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => $reason,
            ]);

            $this->history->record(
                $tagihan->peserta()->firstOrFail(),
                MagangHistoryEvent::InvoiceCancelled,
                $tagihan->invoice_number,
                $previous->value,
                MagangTagihanStatus::Cancelled->value,
                $reason,
                tagihanId: $tagihan->id,
            );

            return $tagihan;
        }, 'Invoice magang dibatalkan', ['tagihan_id' => $tagihanId]);
    }

    protected function resolveTariff(string $tariffId): Tariff
    {
        $tariff = Tariff::query()->internship()->with('bankAccount')->find($tariffId);

        if (! $tariff || ! $tariff->is_active || ! $tariff->isEffective()) {
            throw ValidationException::withMessages([
                'tariff_id' => 'Tarif tidak ditemukan, tidak aktif, atau tidak berlaku hari ini.',
            ]);
        }

        return $tariff;
    }

    protected function resolveBankAccount(Tariff $tariff): BankAccount
    {
        $bank = $tariff->bankAccount?->is_active
            ? $tariff->bankAccount
            : BankAccount::query()->active()->orderByDesc('is_default')->orderBy('bank_name')->first();

        if (! $bank) {
            throw ValidationException::withMessages([
                'tariff_id' => 'Rekening pembayaran belum tersedia. Lengkapi rekening pada Master Tarif atau Master Rekening.',
            ]);
        }

        return $bank;
    }

    /**
     * @return array{0: string, 1: bool}
     */
    protected function resolveAmount(Tariff $tariff, MagangTariffDeterminationData $data): array
    {
        $master = round((float) $tariff->amount, 2);

        if (! $data->override) {
            return [number_format($master, 2, '.', ''), false];
        }

        $errors = [];

        if ($data->amount === null || ! is_numeric($data->amount) || (float) $data->amount < 0) {
            $errors['amount'] = 'Nominal transaksi wajib diisi dengan angka yang valid.';
        } elseif (round((float) $data->amount, 2) === $master) {
            $errors['amount'] = 'Nominal transaksi sama dengan nominal master. Nonaktifkan override bila tidak ada perubahan.';
        }

        if (blank($data->overrideReason)) {
            $errors['override_reason'] = 'Alasan perubahan nominal wajib diisi.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [number_format(round((float) $data->amount, 2), 2, '.', ''), true];
    }

    protected function notify(string $tagihanId, string $type): void
    {
        $tagihan = MagangTagihan::query()->find($tagihanId);

        if (! $tagihan) {
            return;
        }

        match ($type) {
            'tariff' => $this->mailNotifier->sendTariffDetermined($tagihan),
            'invoice' => $this->mailNotifier->sendInvoiceIssued($tagihan),
        };
    }
}
