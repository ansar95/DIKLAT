<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangTagihanRepositoryInterface;
use App\DTOs\Magang\MagangPembayaranData;
use App\Models\Magang\MagangPembayaran;
use App\Models\Magang\MagangTagihan;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPembayaranStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Unggah bukti pembayaran (berversi) dan verifikasi pembayaran tagihan magang.
 *
 * Setiap unggahan menjadi versi baru; file lama tidak ditimpa maupun dihapus.
 * Status LUNAS bersifat final dan tidak dapat diubah melalui alur normal.
 */
class MagangPaymentService extends BaseService
{
    use RunsAfterCommit;

    public function __construct(
        protected MagangTagihanRepositoryInterface $repository,
        protected MagangDocumentStorage $storage,
        protected MagangHistoryRecorder $history,
        protected MagangMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginatePayments($params);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->repository->paymentCounts($filters);
    }

    public function find(string $tagihanId): MagangTagihan
    {
        return $this->repository->findDetailed($tagihanId);
    }

    /**
     * @return list<string>
     */
    public function proofExtensions(): array
    {
        return array_values((array) config('diklat.magang.payment.proof_mimes', ['pdf', 'jpg', 'jpeg', 'png']));
    }

    public function proofMaxKb(): int
    {
        return (int) config('diklat.magang.payment.proof_max_kb', 2048);
    }

    public function submit(string $tagihanId, MagangPembayaranData $data, UploadedFile $file): MagangPembayaran
    {
        $this->assertValidProof($file);
        $this->storage->begin();

        try {
            return $this->transaction(function () use ($tagihanId, $data, $file) {
                $tagihan = $this->repository->lockForUpdate($tagihanId);

                if (! $tagihan->allowsUpload()) {
                    throw ValidationException::withMessages([
                        'file' => 'Bukti pembayaran tidak dapat diunggah untuk tagihan berstatus "'.$tagihan->status->label().'".',
                    ]);
                }

                $path = $this->storage->store($file, 'pembayaran/'.$tagihan->id);
                $version = (int) MagangPembayaran::withTrashed()->where('tagihan_id', $tagihan->id)->max('version') + 1;
                $previous = $tagihan->status;

                $pembayaran = MagangPembayaran::query()->create([
                    'tagihan_id' => $tagihan->id,
                    'version' => $version,
                    'file_path' => $path,
                    'original_name' => $this->storage->safeOriginalName($file),
                    'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                    'file_size' => $file->getSize() ?: null,
                    'transfer_date' => $data->transferDate,
                    'sender_bank' => $data->senderBank,
                    'sender_name' => $data->senderName,
                    'transfer_amount' => $data->transferAmount,
                    'notes' => $data->notes,
                    'status' => MagangPembayaranStatus::Pending->value,
                    'submitted_by' => Auth::id(),
                    'submitted_at' => now(),
                ]);

                $tagihan->update(['status' => MagangTagihanStatus::AwaitingVerification->value]);

                $difference = $pembayaran->differenceFrom($tagihan->amount);

                $this->history->record(
                    $tagihan->peserta()->firstOrFail(),
                    MagangHistoryEvent::PaymentSubmitted,
                    $tagihan->invoice_number.' · bukti versi '.$version,
                    $previous->value,
                    MagangTagihanStatus::AwaitingVerification->value,
                    collect([
                        'Transfer '.MagangTagihan::rupiah($data->transferAmount).' dari '.$data->senderBank.' a.n. '.$data->senderName,
                        'Tanggal transfer: '.$pembayaran->transfer_date?->translatedFormat('d F Y'),
                        $difference < 0 ? 'Nominal transfer lebih kecil dari tagihan.' : null,
                        $data->notes,
                    ])->filter()->implode("\n"),
                    tagihanId: $tagihan->id,
                );

                $id = $tagihan->id;
                $this->afterCommit(fn () => $this->notify($id, 'received'));

                return $pembayaran;
            }, 'Bukti pembayaran magang diunggah', ['tagihan_id' => $tagihanId]);
        } catch (Throwable $e) {
            $this->storage->rollback();

            throw $e;
        }
    }

    /**
     * Verifikasi bukti pembayaran versi terbaru: disetujui (Lunas), perlu perbaikan, atau ditolak.
     */
    public function verify(string $tagihanId, MagangPembayaranStatus $decision, ?string $notes = null): MagangTagihan
    {
        if (! in_array($decision, MagangPembayaranStatus::decisions(), true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan verifikasi pembayaran tidak valid.']);
        }

        if ($decision->requiresNote() && blank($notes)) {
            throw ValidationException::withMessages(['notes' => 'Alasan wajib diisi untuk keputusan '.$decision->label().'.']);
        }

        return $this->transaction(function () use ($tagihanId, $decision, $notes) {
            $tagihan = $this->repository->lockForUpdate($tagihanId);

            if ($tagihan->status !== MagangTagihanStatus::AwaitingVerification) {
                throw ValidationException::withMessages([
                    'decision' => 'Tagihan berstatus "'.$tagihan->status->label().'" tidak sedang menunggu verifikasi pembayaran.',
                ]);
            }

            $pembayaran = MagangPembayaran::query()
                ->where('tagihan_id', $tagihan->id)
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if (! $pembayaran || $pembayaran->status !== MagangPembayaranStatus::Pending) {
                throw ValidationException::withMessages(['decision' => 'Tidak ada bukti pembayaran yang menunggu verifikasi.']);
            }

            $previous = $tagihan->status;
            $newStatus = $decision->tagihanStatus();

            $pembayaran->update([
                'status' => $decision->value,
                'verification_notes' => filled($notes) ? $notes : null,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $tagihan->update(array_merge(
                ['status' => $newStatus->value],
                $decision === MagangPembayaranStatus::Approved ? [
                    'paid_amount' => $pembayaran->transfer_amount,
                    'paid_at' => now(),
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                ] : [],
            ));

            $event = match ($decision) {
                MagangPembayaranStatus::Approved => MagangHistoryEvent::PaymentApproved,
                MagangPembayaranStatus::RevisionRequired => MagangHistoryEvent::PaymentRevisionRequested,
                default => MagangHistoryEvent::PaymentRejected,
            };

            $this->history->record(
                $tagihan->peserta()->firstOrFail(),
                $event,
                $tagihan->invoice_number.' · bukti versi '.$pembayaran->version,
                $previous->value,
                $newStatus->value,
                $notes,
                tagihanId: $tagihan->id,
            );

            $id = $tagihan->id;
            $type = $decision->value;
            $this->afterCommit(fn () => $this->notify($id, $type, (string) $notes));

            return $tagihan;
        }, 'Pembayaran magang diverifikasi', ['tagihan_id' => $tagihanId, 'decision' => $decision->value]);
    }

    protected function assertValidProof(UploadedFile $file): void
    {
        $extensions = $this->proofExtensions();
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, $extensions, true)) {
            throw ValidationException::withMessages(['file' => 'Format bukti pembayaran harus: '.implode(', ', $extensions).'.']);
        }

        if ($file->getSize() > $this->proofMaxKb() * 1024) {
            throw ValidationException::withMessages(['file' => 'Ukuran bukti pembayaran maksimal '.number_format($this->proofMaxKb()).' KB.']);
        }
    }

    protected function notify(string $tagihanId, string $type, string $notes = ''): void
    {
        $tagihan = MagangTagihan::query()->find($tagihanId);

        if (! $tagihan) {
            return;
        }

        match ($type) {
            'received' => $this->mailNotifier->sendPaymentReceived($tagihan),
            MagangPembayaranStatus::Approved->value => $this->mailNotifier->sendPaymentApproved($tagihan),
            MagangPembayaranStatus::RevisionRequired->value => $this->mailNotifier->sendPaymentRevisionRequired($tagihan, $notes),
            MagangPembayaranStatus::Rejected->value => $this->mailNotifier->sendPaymentRejected($tagihan, $notes),
            default => null,
        };
    }
}
