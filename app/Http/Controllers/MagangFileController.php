<?php

namespace App\Http\Controllers;

use App\Models\Magang\MagangDokumenPeserta;
use App\Models\Magang\MagangPembayaran;
use App\Models\Magang\MagangSuratMasuk;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MagangFileController extends Controller
{
    public function letter(string $suratMasuk): StreamedResponse
    {
        $record = MagangSuratMasuk::query()->findOrFail($suratMasuk);
        Gate::authorize('view', $record);

        return $this->stream($record->file_path, $record->file_original_name, $record->file_mime_type);
    }

    public function document(string $dokumen): StreamedResponse
    {
        $record = MagangDokumenPeserta::query()->with('peserta')->findOrFail($dokumen);
        abort_unless($record->peserta, 404);
        Gate::authorize('view', $record->peserta);

        return $this->stream($record->file_path, $record->original_name, $record->mime_type);
    }

    public function payment(string $pembayaran): StreamedResponse
    {
        $record = MagangPembayaran::query()->with('tagihan')->findOrFail($pembayaran);
        abort_unless($record->tagihan, 404);
        Gate::authorize('view', $record->tagihan);

        return $this->stream($record->file_path, $record->original_name, $record->mime_type);
    }

    protected function stream(?string $path, ?string $originalName, ?string $mime): StreamedResponse
    {
        $disk = Storage::disk((string) config('diklat.magang.disk', 'local'));

        abort_unless(filled($path) && $disk->exists($path), 404, 'File tidak ditemukan.');

        $extension = pathinfo((string) $path, PATHINFO_EXTENSION);
        $base = Str::slug(pathinfo((string) $originalName, PATHINFO_FILENAME)) ?: 'dokumen';
        $filename = $base.($extension !== '' ? '.'.$extension : '');
        $inlineMimes = ['application/pdf', 'image/jpeg', 'image/png'];
        $mime = in_array($mime, $inlineMimes, true) ? $mime : 'application/octet-stream';
        $disposition = $mime === 'application/octet-stream' ? 'attachment' : 'inline';

        return $disk->response($path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
