<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\ServiceRequirement;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangDokumenStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Penyimpanan file Magang di disk privat dengan nama acak dan versioning dokumen.
 * Path yang disimpan selama satu operasi dicatat agar dapat dibersihkan bila transaksi gagal.
 */
class MagangDocumentStorage extends BaseService
{
    /** @var list<string> */
    protected array $storedPaths = [];

    public function begin(): void
    {
        $this->storedPaths = [];
    }

    public function rollback(): void
    {
        $this->deleteFiles($this->storedPaths);
        $this->storedPaths = [];
    }

    public function store(UploadedFile $file, string $directory, string $errorKey = 'file'): string
    {
        $path = $file->store(
            trim((string) config('diklat.magang.storage_path', 'magang'), '/').'/'.$directory,
            $this->disk(),
        );

        if (! $path) {
            throw ValidationException::withMessages([$errorKey => 'Gagal menyimpan file. Silakan coba lagi.']);
        }

        $this->storedPaths[] = $path;

        return $path;
    }

    /**
     * Simpan versi baru dokumen; versi lama tetap disimpan (is_current = false).
     */
    public function storeDocument(MagangPeserta $peserta, ServiceRequirement $requirement, UploadedFile $file): MagangDokumenPeserta
    {
        $path = $this->store($file, 'peserta/'.$peserta->id);

        $nextVersion = (int) MagangDokumenPeserta::withTrashed()
            ->where('peserta_id', $peserta->id)
            ->where('service_requirement_id', $requirement->id)
            ->max('version') + 1;

        MagangDokumenPeserta::query()
            ->where('peserta_id', $peserta->id)
            ->where('service_requirement_id', $requirement->id)
            ->where('is_current', true)
            ->update(['is_current' => false]);

        return MagangDokumenPeserta::query()->create([
            'peserta_id' => $peserta->id,
            'service_requirement_id' => $requirement->id,
            'original_name' => $this->safeOriginalName($file),
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'file_size' => $file->getSize() ?: null,
            'version' => $nextVersion,
            'is_current' => true,
            'status' => MagangDokumenStatus::Pending->value,
            'uploaded_by' => Auth::id(),
            'uploaded_at' => now(),
        ]);
    }

    public function fileError(ServiceRequirement $requirement, UploadedFile $file): ?string
    {
        $mimes = $this->allowedExtensions($requirement);

        if ($mimes !== [] && ! in_array(strtolower((string) $file->getClientOriginalExtension()), $mimes, true)) {
            return '"'.$requirement->name.'": format file tidak sesuai. Diizinkan: '.implode(', ', $mimes).'.';
        }

        $maxKb = (int) $requirement->max_size_kb;

        if ($maxKb > 0 && $file->getSize() > $maxKb * 1024) {
            return '"'.$requirement->name.'": ukuran file melebihi batas '.number_format($maxKb).' KB.';
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function allowedExtensions(ServiceRequirement $requirement): array
    {
        return collect(explode(',', (string) $requirement->allowed_mimes))
            ->map(fn ($mime) => trim(strtolower($mime)))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Nama asli hanya untuk tampilan; file disimpan dengan nama acak.
     */
    public function safeOriginalName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', (string) $file->getClientOriginalName()));
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', mb_check_encoding($name, 'UTF-8') ? $name : '');

        if ($name === '' || pathinfo($name, PATHINFO_EXTENSION) === '') {
            $name = 'dokumen.'.strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));
        }

        return mb_substr($name, 0, 255);
    }

    /**
     * @param  list<string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        $disk = Storage::disk($this->disk());

        foreach (array_filter($paths) as $path) {
            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }

    public function disk(): string
    {
        return (string) config('diklat.magang.disk', 'local');
    }
}
