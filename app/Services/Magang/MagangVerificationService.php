<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangPesertaRepositoryInterface;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangVerificationDecisionData;
use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\ServiceRequirement;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPesertaStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Verifikasi pendaftaran peserta magang: data peserta, dokumen persyaratan, dan keputusan akhir.
 *
 * Status peserta dihitung ulang setelah setiap keputusan item (lihat recalculate()).
 * Keputusan akhir "Lolos Verifikasi" hanya melalui approve() setelah readiness() kosong.
 */
class MagangVerificationService extends BaseService
{
    /** Kolom data yang wajib terisi sebelum pendaftaran dapat disetujui. */
    public const REQUIRED_FIELDS = [
        'full_name' => 'Nama lengkap',
        'gender' => 'Jenis kelamin',
        'education_level_id' => 'Jenjang pendidikan',
        'study_program_id' => 'Program studi',
    ];

    /** @var list<array{type: string, peserta_id: string, notes: string}> */
    protected array $pendingMails = [];

    public function __construct(
        protected MagangPesertaRepositoryInterface $repository,
        protected MagangSuratMasukService $suratMasukService,
        protected MagangDocumentStorage $storage,
        protected MagangHistoryRecorder $history,
        protected MagangMailNotifier $mailNotifier,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginate($params);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<string, int>
     */
    public function statusCounts(array $filters = []): Collection
    {
        return $this->repository->statusCounts($filters);
    }

    public function find(string $id): MagangPeserta
    {
        return $this->repository->findDetailed($id);
    }

    /**
     * @return Collection<int, ServiceRequirement>
     */
    public function requirements(): Collection
    {
        return $this->suratMasukService->requirements();
    }

    /**
     * Daftar persyaratan aktif beserta dokumen versi terkini dan riwayat versinya.
     *
     * @return Collection<int, array{requirement: ServiceRequirement, document: ?MagangDokumenPeserta, status: ?MagangDokumenStatus, versions: Collection<int, MagangDokumenPeserta>}>
     */
    public function checklist(MagangPeserta $peserta, ?Collection $requirements = null): Collection
    {
        $documents = $peserta->relationLoaded('dokumen')
            ? $peserta->dokumen
            : $peserta->dokumen()->with('persyaratan')->get();

        return ($requirements ?? $this->requirements())->map(function (ServiceRequirement $requirement) use ($documents) {
            $versions = $documents->where('service_requirement_id', $requirement->id)->sortByDesc('version')->values();
            $current = $versions->firstWhere('is_current', true);

            return [
                'requirement' => $requirement,
                'document' => $current,
                'status' => $current?->statusOrPending(),
                'versions' => $versions,
            ];
        })->values();
    }

    /**
     * Alasan pendaftaran belum dapat disetujui. Kosong berarti siap disetujui.
     *
     * @return list<string>
     */
    public function readiness(MagangPeserta $peserta, ?Collection $checklist = null): array
    {
        $reasons = [];

        if (! $peserta->status?->isVerifiable()) {
            return ['Status pendaftaran saat ini "'.($peserta->status?->label() ?? '-').'".'];
        }

        if ($peserta->status === MagangPesertaStatus::RevisionRequired) {
            $reasons[] = 'Menunggu perbaikan data/dokumen dari pendaftar.';
        }

        foreach ($this->missingFields($peserta) as $label) {
            $reasons[] = $label.' belum diisi.';
        }

        $reasons[] = match ($peserta->dataStatusOrPending()) {
            MagangDataStatus::Pending => 'Data peserta belum diverifikasi.',
            MagangDataStatus::RevisionRequired => 'Data peserta perlu diperbaiki.',
            MagangDataStatus::Approved => null,
        };

        foreach ($checklist ?? $this->checklist($peserta) as $item) {
            $name = $item['requirement']->name;

            if (! $item['document']) {
                if ($item['requirement']->is_required) {
                    $reasons[] = $name.' belum diunggah.';
                }

                continue;
            }

            $reasons[] = match ($item['status']) {
                MagangDokumenStatus::Pending => $name.' belum diverifikasi.',
                MagangDokumenStatus::RevisionRequired => $name.' memerlukan revisi.',
                MagangDokumenStatus::Rejected => $name.' ditolak.',
                default => null,
            };
        }

        return array_values(array_filter($reasons));
    }

    /**
     * Item yang ditandai perlu diperbaiki (dipakai untuk email, revisi, dan tampilan pendaftar).
     *
     * @return list<array{type: string, label: string, notes: ?string, requirement_id: ?string}>
     */
    public function revisionItems(MagangPeserta $peserta, ?Collection $checklist = null): array
    {
        $items = [];

        if ($peserta->dataStatusOrPending() === MagangDataStatus::RevisionRequired) {
            $items[] = ['type' => 'data', 'label' => 'Data peserta', 'notes' => $peserta->data_notes, 'requirement_id' => null];
        }

        foreach ($checklist ?? $this->checklist($peserta) as $item) {
            $requirement = $item['requirement'];

            if (! $item['document'] && $requirement->is_required) {
                $items[] = ['type' => 'document', 'label' => $requirement->name, 'notes' => 'Dokumen belum diunggah.', 'requirement_id' => $requirement->id];
            } elseif ($item['status'] === MagangDokumenStatus::RevisionRequired) {
                $items[] = ['type' => 'document', 'label' => $requirement->name, 'notes' => $item['document']->verification_notes, 'requirement_id' => $requirement->id];
            }
        }

        return $items;
    }

    public function verifyData(string $pesertaId, MagangVerificationDecisionData $decision): MagangPeserta
    {
        $status = MagangDataStatus::tryFrom($decision->status);

        if (! in_array($status, [MagangDataStatus::Approved, MagangDataStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages(['status' => 'Keputusan verifikasi data tidak valid.']);
        }

        if ($status === MagangDataStatus::RevisionRequired && blank($decision->notes)) {
            throw ValidationException::withMessages(['notes' => 'Catatan wajib diisi bila data perlu diperbaiki.']);
        }

        return $this->transaction(function () use ($pesertaId, $status, $decision) {
            $peserta = $this->lockVerifiable($pesertaId);
            $previous = $peserta->dataStatusOrPending();

            $peserta->update([
                'data_status' => $status->value,
                'data_notes' => $decision->notes,
            ]);

            $this->history->record(
                $peserta,
                MagangHistoryEvent::DataVerified,
                'Data peserta',
                $previous->value,
                $status->value,
                $decision->notes,
            );

            $this->recalculate($peserta);

            return $peserta;
        });
    }

    public function verifyDocument(string $dokumenId, MagangVerificationDecisionData $decision): MagangDokumenPeserta
    {
        $status = MagangDokumenStatus::tryFrom($decision->status);

        if (! in_array($status, MagangDokumenStatus::decisions(), true)) {
            throw ValidationException::withMessages(['status' => 'Keputusan verifikasi dokumen tidak valid.']);
        }

        if ($status->requiresNote() && blank($decision->notes)) {
            throw ValidationException::withMessages(['notes' => 'Catatan verifikasi wajib diisi untuk status '.$status->label().'.']);
        }

        return $this->transaction(function () use ($dokumenId, $status, $decision) {
            $dokumen = MagangDokumenPeserta::query()->with('persyaratan')->lockForUpdate()->findOrFail($dokumenId);

            if (! $dokumen->is_current) {
                throw ValidationException::withMessages(['status' => 'Hanya dokumen versi terbaru yang dapat diverifikasi.']);
            }

            $peserta = $this->lockVerifiable($dokumen->peserta_id);
            $previous = $dokumen->statusOrPending();

            $dokumen->update([
                'status' => $status->value,
                'verification_notes' => $decision->notes,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $this->history->record(
                $peserta,
                MagangHistoryEvent::DocumentVerified,
                ($dokumen->persyaratan?->name ?? 'Dokumen').' (versi '.$dokumen->version.')',
                $previous->value,
                $status->value,
                $decision->notes,
                $dokumen->id,
            );

            $this->recalculate($peserta);

            return $dokumen;
        });
    }

    public function approve(string $pesertaId, ?string $notes = null): MagangPeserta
    {
        return $this->transaction(function () use ($pesertaId, $notes) {
            $peserta = $this->lockVerifiable($pesertaId);
            $reasons = $this->readiness($peserta);

            if ($reasons !== []) {
                throw ValidationException::withMessages(['decision' => "Belum dapat disetujui:\n- ".implode("\n- ", $reasons)]);
            }

            $previous = $peserta->status;

            $peserta->update([
                'status' => MagangPesertaStatus::Verified->value,
                'verification_notes' => $notes,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            $this->history->record(
                $peserta,
                MagangHistoryEvent::Approved,
                'Pendaftaran',
                $previous->value,
                MagangPesertaStatus::Verified->value,
                $notes,
            );

            $this->queueMail('approved', $peserta);

            return $peserta;
        });
    }

    public function requestRevision(string $pesertaId, ?string $notes = null): MagangPeserta
    {
        return $this->transaction(function () use ($pesertaId, $notes) {
            $peserta = $this->lockVerifiable($pesertaId);
            $checklist = $this->checklist($peserta);

            if ($checklist->contains(fn ($item) => $item['status'] === MagangDokumenStatus::Rejected)) {
                throw ValidationException::withMessages([
                    'decision' => 'Terdapat dokumen yang ditolak. Ubah keputusan dokumen tersebut atau tolak pendaftaran.',
                ]);
            }

            if ($this->revisionItems($peserta, $checklist) === []) {
                throw ValidationException::withMessages([
                    'decision' => 'Tandai minimal satu data atau dokumen sebagai "Perlu Revisi" sebelum meminta revisi.',
                ]);
            }

            $this->transitionToRevision($peserta, $checklist, $notes, notify: true);

            return $peserta;
        });
    }

    public function reject(string $pesertaId, string $reason): MagangPeserta
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['notes' => 'Alasan penolakan wajib diisi.']);
        }

        return $this->transaction(function () use ($pesertaId, $reason) {
            $peserta = $this->lockVerifiable($pesertaId);
            $this->transitionToRejected($peserta, $reason);

            return $peserta;
        });
    }

    /**
     * Perbaikan oleh pendaftar: hanya data/dokumen yang ditandai yang boleh diubah.
     *
     * @param  array<string, UploadedFile|null>  $documents  keyed by service_requirement_id
     */
    public function submitRevision(string $pesertaId, ?MagangPesertaData $data, array $documents): MagangPeserta
    {
        $this->storage->begin();

        try {
            $peserta = $this->transaction(function () use ($pesertaId, $data, $documents) {
                $peserta = $this->repository->lockForUpdate($pesertaId);

                if ($peserta->status !== MagangPesertaStatus::RevisionRequired) {
                    throw ValidationException::withMessages(['revision' => 'Pendaftaran ini tidak sedang dalam status Perlu Revisi.']);
                }

                $peserta->load(['suratMasuk', 'dokumen.persyaratan']);
                $checklist = $this->checklist($peserta)->keyBy(fn ($item) => $item['requirement']->id);
                $errors = [];

                if ($peserta->canEditData()) {
                    if (! $data) {
                        $errors['data'] = 'Data peserta wajib diperbaiki.';
                    } else {
                        foreach ($this->suratMasukService->academicErrors($peserta->suratMasuk, $data) as $field => $message) {
                            $errors["data.{$field}"] = $message;
                        }
                    }
                }

                $uploads = array_filter($documents, fn ($file) => $file instanceof UploadedFile);

                foreach ($uploads as $requirementId => $file) {
                    $item = $checklist->get($requirementId);

                    if (! $item) {
                        $errors["documents.{$requirementId}"] = 'Persyaratan dokumen tidak ditemukan atau tidak aktif.';
                    } elseif (! $peserta->canReplaceDocument($item['document'])) {
                        $errors["documents.{$requirementId}"] = '"'.$item['requirement']->name.'" tidak diminta untuk diunggah ulang.';
                    } elseif ($error = $this->storage->fileError($item['requirement'], $file)) {
                        $errors["documents.{$requirementId}"] = $error;
                    }
                }

                foreach ($this->revisionItems($peserta, $checklist->values()) as $item) {
                    if ($item['type'] === 'document' && ! isset($uploads[$item['requirement_id']])) {
                        $errors["documents.{$item['requirement_id']}"] ??= '"'.$item['label'].'" wajib diunggah ulang.';
                    }
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                if ($peserta->canEditData() && $data) {
                    $peserta->fill($data->toArray());
                    $changed = array_keys($peserta->getDirty());
                    $peserta->data_status = MagangDataStatus::Pending;
                    $peserta->save();

                    $this->history->record(
                        $peserta,
                        MagangHistoryEvent::DataUpdated,
                        'Data peserta',
                        notes: $changed === [] ? 'Data dikirim ulang tanpa perubahan.' : 'Kolom diperbarui: '.implode(', ', $changed),
                    );
                }

                foreach ($uploads as $requirementId => $file) {
                    $requirement = $checklist->get($requirementId)['requirement'];
                    $dokumen = $this->storage->storeDocument($peserta, $requirement, $file);

                    $this->history->record(
                        $peserta,
                        MagangHistoryEvent::DocumentUploaded,
                        $requirement->name.' (versi '.$dokumen->version.')',
                        newStatus: MagangDokumenStatus::Pending->value,
                        dokumenId: $dokumen->id,
                    );
                }

                $peserta->update([
                    'status' => MagangPesertaStatus::AwaitingVerification->value,
                    'submitted_at' => now(),
                ]);

                $this->history->record(
                    $peserta,
                    MagangHistoryEvent::Resubmitted,
                    'Perbaikan pendaftaran',
                    MagangPesertaStatus::RevisionRequired->value,
                    MagangPesertaStatus::AwaitingVerification->value,
                );

                $this->queueMail('received', $peserta);

                return $peserta;
            });
        } catch (Throwable $e) {
            $this->storage->rollback();

            throw $e;
        }

        return $peserta;
    }

    /**
     * Hitung ulang status peserta setelah keputusan item. Diperluas di sini bila ada aturan baru.
     *
     * - Selama masih ada item yang belum diputuskan, status tidak berubah (kecuali revisi yang sudah tuntas).
     * - Semua item diputuskan: ada dokumen ditolak => Ditolak; ada yang perlu revisi => Perlu Revisi;
     *   semua disetujui => tetap Menunggu Verifikasi dan siap untuk "Setujui Pendaftaran".
     */
    protected function recalculate(MagangPeserta $peserta): void
    {
        $peserta->unsetRelation('dokumen');
        $checklist = $this->checklist($peserta);
        $revisionItems = $this->revisionItems($peserta, $checklist);

        if ($peserta->status === MagangPesertaStatus::RevisionRequired && $revisionItems === []) {
            $this->changeStatus($peserta, MagangPesertaStatus::AwaitingVerification, 'Tidak ada lagi item yang perlu diperbaiki.');

            return;
        }

        $undecided = $peserta->dataStatusOrPending() === MagangDataStatus::Pending
            || $checklist->contains(fn ($item) => $item['status'] === MagangDokumenStatus::Pending);

        if ($undecided) {
            return;
        }

        $rejected = $checklist->filter(fn ($item) => $item['status'] === MagangDokumenStatus::Rejected);

        if ($rejected->isNotEmpty()) {
            $reason = $rejected
                ->map(fn ($item) => $item['requirement']->name.': '.$item['document']->verification_notes)
                ->implode("\n");

            $this->transitionToRejected($peserta, $reason);

            return;
        }

        if ($revisionItems !== [] && $peserta->status === MagangPesertaStatus::AwaitingVerification) {
            $this->transitionToRevision($peserta, $checklist, null);
        }
    }

    protected function transitionToRevision(MagangPeserta $peserta, Collection $checklist, ?string $notes, bool $notify = false): void
    {
        $previous = $peserta->status;
        $summary = collect($this->revisionItems($peserta, $checklist))
            ->map(fn ($item) => '- '.$item['label'].(filled($item['notes']) ? ': '.$item['notes'] : ''))
            ->implode("\n");

        if (filled($notes)) {
            $summary = $notes."\n".$summary;
        }

        $peserta->update([
            'status' => MagangPesertaStatus::RevisionRequired->value,
            'verification_notes' => $notes,
        ]);

        $this->history->record(
            $peserta,
            MagangHistoryEvent::RevisionRequested,
            'Pendaftaran',
            $previous?->value,
            MagangPesertaStatus::RevisionRequired->value,
            $summary,
        );

        if ($notify || $previous !== MagangPesertaStatus::RevisionRequired) {
            $this->queueMail('revision', $peserta, $summary);
        }
    }

    protected function transitionToRejected(MagangPeserta $peserta, string $reason): void
    {
        $previous = $peserta->status;

        $peserta->update([
            'status' => MagangPesertaStatus::Rejected->value,
            'verification_notes' => $reason,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        $this->history->record(
            $peserta,
            MagangHistoryEvent::Rejected,
            'Pendaftaran',
            $previous?->value,
            MagangPesertaStatus::Rejected->value,
            $reason,
        );

        $this->queueMail('rejected', $peserta, $reason);
    }

    protected function changeStatus(MagangPeserta $peserta, MagangPesertaStatus $status, string $notes): void
    {
        $previous = $peserta->status;
        $peserta->update(['status' => $status->value]);

        $this->history->record($peserta, MagangHistoryEvent::StatusChanged, 'Pendaftaran', $previous?->value, $status->value, $notes);
    }

    /**
     * @return list<string>
     */
    protected function missingFields(MagangPeserta $peserta): array
    {
        return collect(self::REQUIRED_FIELDS)
            ->filter(fn ($label, $field) => blank($peserta->getAttribute($field)))
            ->values()
            ->all();
    }

    protected function lockVerifiable(string $pesertaId): MagangPeserta
    {
        $peserta = $this->repository->lockForUpdate($pesertaId);

        if (! $peserta->status?->isVerifiable()) {
            throw ValidationException::withMessages([
                'decision' => 'Pendaftaran dengan status "'.($peserta->status?->label() ?? '-').'" tidak dapat diverifikasi lagi.',
            ]);
        }

        return $peserta;
    }

    protected function queueMail(string $type, MagangPeserta $peserta, string $notes = ''): void
    {
        $this->pendingMails[] = ['type' => $type, 'peserta_id' => $peserta->id, 'notes' => $notes];
    }

    /**
     * Jalankan dalam transaksi; email hanya dikirim setelah commit berhasil.
     */
    protected function transaction(callable $callback): mixed
    {
        $this->pendingMails = [];

        try {
            $result = DB::transaction($callback);
        } catch (Throwable $e) {
            $this->pendingMails = [];

            throw $e;
        }

        $mails = $this->pendingMails;
        $this->pendingMails = [];

        foreach ($mails as $mail) {
            $peserta = MagangPeserta::query()->find($mail['peserta_id']);

            if (! $peserta) {
                continue;
            }

            match ($mail['type']) {
                'received' => $this->mailNotifier->sendReceived($peserta),
                'revision' => $this->mailNotifier->sendRevisionRequired($peserta, $mail['notes']),
                'rejected' => $this->mailNotifier->sendRejected($peserta, $mail['notes']),
                'approved' => $this->mailNotifier->sendApproved($peserta),
            };
        }

        Log::info('Verifikasi magang diproses', [
            'mails' => array_column($mails, 'type'),
            'user_id' => Auth::id(),
        ]);

        return $result instanceof MagangPeserta || $result instanceof MagangDokumenPeserta ? $result->refresh() : $result;
    }
}
