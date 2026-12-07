<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangSuratMasukRepositoryInterface;
use App\DTOs\Magang\MagangPesertaData;
use App\DTOs\Magang\MagangSuratMasukData;
use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratMasuk;
use App\Models\Master\Major;
use App\Models\Master\ServiceRequirement;
use App\Models\Master\StudyProgram;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangDataStatus;
use App\Support\Enums\MagangDokumenStatus;
use App\Support\Enums\MagangHistoryEvent;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangSuratMasukStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class MagangSuratMasukService extends BaseService
{
    /** @var list<string> */
    protected array $newPesertaIds = [];

    public function __construct(
        protected MagangSuratMasukRepositoryInterface $repository,
        protected MagangRegistrationNumberGenerator $numberGenerator,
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

    public function find(string $id): MagangSuratMasuk
    {
        return $this->repository->findDetailed($id);
    }

    /**
     * Persyaratan dokumen peserta magang yang aktif (Master Persyaratan kategori Magang).
     *
     * @return Collection<int, ServiceRequirement>
     */
    public function requirements(): Collection
    {
        return ServiceRequirement::query()
            ->internship()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Simpan surat masuk beserta seluruh peserta & dokumennya secara atomik.
     *
     * @param  list<array{data: MagangPesertaData, documents?: array<string, UploadedFile|null>}>  $participants
     */
    public function save(?string $id, MagangSuratMasukData $data, ?UploadedFile $letterFile, array $participants): MagangSuratMasuk
    {
        $this->storage->begin();
        $this->newPesertaIds = [];
        $obsoletePaths = [];

        try {
            $surat = DB::transaction(function () use ($id, $data, $letterFile, $participants, &$obsoletePaths) {
                if ($participants === []) {
                    throw ValidationException::withMessages(['participants' => 'Tambahkan minimal satu peserta magang.']);
                }

                $surat = $id ? $this->repository->lockForUpdate($id) : null;

                if (! $surat && ! $letterFile) {
                    throw ValidationException::withMessages(['letter_file' => 'File surat masuk wajib diunggah.']);
                }

                $attributes = array_merge($data->toArray(), ['updated_by' => Auth::id()]);

                if (! $surat) {
                    $surat = MagangSuratMasuk::query()->create(array_merge($attributes, [
                        'status' => MagangSuratMasukStatus::AwaitingVerification->value,
                        'created_by' => Auth::id(),
                        'file_path' => '',
                        'file_original_name' => '',
                    ]));
                } else {
                    $surat->update($attributes);
                }

                if ($letterFile) {
                    if (filled($surat->file_path)) {
                        $obsoletePaths[] = $surat->file_path;
                    }

                    $surat->update($this->storeLetterFile($surat, $letterFile));
                }

                $this->syncParticipants($surat, $participants);

                return $surat;
            });
        } catch (Throwable $e) {
            $this->storage->rollback();

            throw $e;
        }

        $this->storage->deleteFiles($obsoletePaths);

        MagangPeserta::query()
            ->whereIn('id', $this->newPesertaIds)
            ->get()
            ->each(fn (MagangPeserta $peserta) => $this->mailNotifier->sendReceived($peserta));

        Log::info('Surat masuk magang disimpan', [
            'surat_masuk_id' => $surat->id,
            'participants' => count($participants),
            'user_id' => Auth::id(),
        ]);

        return $this->repository->findDetailed($surat->id);
    }

    public function delete(string $id): void
    {
        DB::transaction(function () use ($id) {
            $surat = $this->repository->lockForUpdate($id);

            $pesertaIds = $surat->peserta()->pluck('id');
            MagangDokumenPeserta::query()->whereIn('peserta_id', $pesertaIds)->delete();
            MagangPeserta::query()->whereIn('id', $pesertaIds)->delete();
            $surat->delete();
        });

        Log::info('Surat masuk magang dihapus', ['surat_masuk_id' => $id, 'user_id' => Auth::id()]);
    }

    /**
     * Peserta yang sudah masuk proses verifikasi lanjutan (revisi/lolos/ditolak) tidak diubah
     * dari form surat masuk; perbaikan dilakukan melalui halaman Perbaikan Pendaftaran.
     *
     * @param  list<array{data: MagangPesertaData, documents?: array<string, UploadedFile|null>}>  $participants
     */
    protected function syncParticipants(MagangSuratMasuk $surat, array $participants): void
    {
        $existing = $surat->peserta()->with('dokumenAktif')->get()->keyBy('id');
        $requirements = $this->requirements()->keyBy('id');
        $errors = [];
        $keptIds = [];

        foreach ($participants as $index => $item) {
            $data = $item['data'];
            $current = $data->id !== null ? $existing->get($data->id) : null;

            if ($data->id !== null && ! $current) {
                $errors["participants.{$index}.full_name"] = 'Peserta tidak ditemukan pada surat masuk ini.';

                continue;
            }

            if ($current && ! $current->canEditData()) {
                continue;
            }

            foreach ($this->academicErrors($surat, $data) as $field => $message) {
                $errors["participants.{$index}.{$field}"] = $message;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($participants as $index => $item) {
            $data = $item['data'];
            $isNew = $data->id === null;

            if (! $isNew) {
                /** @var MagangPeserta $peserta */
                $peserta = $existing->get($data->id);
                $this->updateExistingData($peserta, $data);
            } else {
                $peserta = MagangPeserta::query()->create(array_merge($data->toArray(), [
                    'surat_masuk_id' => $surat->id,
                    'registration_number' => $this->numberGenerator->generate(),
                    'status' => MagangPesertaStatus::AwaitingVerification->value,
                    'data_status' => MagangDataStatus::Pending->value,
                    'submitted_at' => now(),
                    'created_by' => Auth::id(),
                ]));

                $this->newPesertaIds[] = $peserta->id;
                $this->history->record(
                    $peserta,
                    MagangHistoryEvent::Created,
                    'Pendaftaran peserta',
                    newStatus: MagangPesertaStatus::AwaitingVerification->value,
                    notes: 'Nomor surat: '.$surat->letter_number,
                );
            }

            $keptIds[] = $peserta->id;
            $currentDocuments = $isNew ? collect() : $peserta->dokumenAktif->keyBy('service_requirement_id');
            $uploads = array_filter($item['documents'] ?? [], fn ($file) => $file instanceof UploadedFile);

            if (! $isNew && $peserta->isLockedForRegistrationEdit()) {
                foreach (array_keys($uploads) as $requirementId) {
                    $errors["participants.{$index}.documents.{$requirementId}"] = 'Peserta sudah diproses verifikasi. Gunakan halaman Perbaikan Pendaftaran.';
                }

                continue;
            }

            foreach ($uploads as $requirementId => $file) {
                $key = "participants.{$index}.documents.{$requirementId}";

                /** @var ServiceRequirement|null $requirement */
                $requirement = $requirements->get($requirementId);

                if (! $requirement) {
                    $errors[$key] = 'Persyaratan dokumen tidak ditemukan atau tidak aktif.';

                    continue;
                }

                if (! $isNew && ! $peserta->canReplaceDocument($currentDocuments->get($requirementId))) {
                    $errors[$key] = '"'.$requirement->name.'" sudah diverifikasi dan tidak dapat diganti.';

                    continue;
                }

                $error = $this->storage->fileError($requirement, $file);

                if ($error !== null) {
                    $errors[$key] = $error;

                    continue;
                }

                $dokumen = $this->storage->storeDocument($peserta, $requirement, $file);
                $this->history->record(
                    $peserta,
                    MagangHistoryEvent::DocumentUploaded,
                    $requirement->name.' (versi '.$dokumen->version.')',
                    newStatus: MagangDokumenStatus::Pending->value,
                    dokumenId: $dokumen->id,
                );
            }

            $currentRequirementIds = $peserta->dokumenAktif()->pluck('service_requirement_id')->all();

            foreach ($requirements->where('is_required', true) as $requirement) {
                if (! in_array($requirement->id, $currentRequirementIds, true)
                    && ! isset($errors["participants.{$index}.documents.{$requirement->id}"])) {
                    $errors["participants.{$index}.documents.{$requirement->id}"] = '"'.$requirement->name.'" wajib diunggah.';
                }
            }
        }

        $removed = $existing->except($keptIds);

        foreach ($removed as $peserta) {
            if ($peserta->isLockedForRegistrationEdit()) {
                $errors['participants'] = 'Peserta "'.$peserta->full_name.'" sudah diproses verifikasi dan tidak dapat dihapus.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($removed->isNotEmpty()) {
            MagangDokumenPeserta::query()->whereIn('peserta_id', $removed->keys())->delete();
            MagangPeserta::query()->whereIn('id', $removed->keys())->delete();
        }
    }

    protected function updateExistingData(MagangPeserta $peserta, MagangPesertaData $data): void
    {
        if (! $peserta->canEditData()) {
            return;
        }

        $peserta->fill($data->toArray());

        if (! $peserta->isDirty()) {
            return;
        }

        $changed = array_keys($peserta->getDirty());

        if ($peserta->dataStatusOrPending() === MagangDataStatus::RevisionRequired) {
            $peserta->data_status = MagangDataStatus::Pending;
        }

        $peserta->save();

        $this->history->record(
            $peserta,
            MagangHistoryEvent::DataUpdated,
            'Data peserta',
            notes: 'Kolom diperbarui: '.implode(', ', $changed),
        );
    }

    /**
     * @return array<string, string>
     */
    public function academicErrors(MagangSuratMasuk $surat, MagangPesertaData $data): array
    {
        $errors = [];

        $programBelongsToCampus = StudyProgram::query()
            ->whereKey($data->study_program_id)
            ->where('campus_id', $surat->campus_id)
            ->exists();

        if (! $programBelongsToCampus) {
            $errors['study_program_id'] = 'Program studi tidak sesuai dengan institusi pada surat masuk.';
        }

        if ($data->major_id !== null
            && ! Major::query()->whereKey($data->major_id)->where('study_program_id', $data->study_program_id)->exists()) {
            $errors['major_id'] = 'Jurusan tidak sesuai dengan program studi yang dipilih.';
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    protected function storeLetterFile(MagangSuratMasuk $surat, UploadedFile $file): array
    {
        $allowed = array_map('strtolower', (array) config('diklat.magang.letter_mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        if (! in_array(strtolower((string) $file->getClientOriginalExtension()), $allowed, true)) {
            throw ValidationException::withMessages([
                'letter_file' => 'Format file surat masuk tidak sesuai. Diizinkan: '.implode(', ', $allowed).'.',
            ]);
        }

        $path = $this->storage->store($file, 'surat-masuk/'.$surat->id, 'letter_file');

        return [
            'file_path' => $path,
            'file_original_name' => $this->storage->safeOriginalName($file),
            'file_mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'file_size' => $file->getSize() ?: null,
        ];
    }
}
