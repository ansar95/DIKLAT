<?php

namespace App\Services\Settings;

use App\Models\AppSetting;
use App\Services\Concerns\BaseService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LetterheadService extends BaseService
{
    public function path(): ?string
    {
        return AppSetting::getValue(AppSetting::LETTERHEAD_PATH);
    }

    public function absolutePath(): ?string
    {
        $path = $this->path();
        if (blank($path)) {
            return null;
        }

        $disk = config('diklat.letter.disk', 'public');
        $absolute = Storage::disk($disk)->path($path);

        return is_file($absolute) ? $absolute : null;
    }

    public function url(): ?string
    {
        $path = $this->path();
        if (blank($path)) {
            return null;
        }

        return '/storage/'.ltrim($path, '/');
    }

    public function hasLetterhead(): bool
    {
        return filled($this->absolutePath());
    }

    public function store(UploadedFile $file): string
    {
        $this->assertValidFile($file);

        $disk = config('diklat.letter.disk', 'public');
        $directory = trim((string) config('diklat.letter.letterhead_path', 'letterheads'), '/');
        $stored = $file->store($directory, $disk);

        $previous = $this->path();
        AppSetting::setValue(AppSetting::LETTERHEAD_PATH, $stored);

        if ($previous && $previous !== $stored && Storage::disk($disk)->exists($previous)) {
            Storage::disk($disk)->delete($previous);
        }

        return $stored;
    }

    public function remove(): void
    {
        $path = $this->path();
        $disk = config('diklat.letter.disk', 'public');

        AppSetting::forgetValue(AppSetting::LETTERHEAD_PATH);

        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    protected function assertValidFile(UploadedFile $file): void
    {
        $mimes = config('diklat.letter.letterhead_mimes', ['jpg', 'jpeg', 'png']);
        $maxKb = (int) config('diklat.letter.letterhead_max_kb', 2048);
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, $mimes, true)) {
            throw ValidationException::withMessages([
                'letterhead' => 'Format kop surat harus JPG, JPEG, atau PNG.',
            ]);
        }

        if ($file->getSize() > ($maxKb * 1024)) {
            throw ValidationException::withMessages([
                'letterhead' => 'Ukuran kop surat melebihi batas '.$maxKb.' KB.',
            ]);
        }
    }
}
