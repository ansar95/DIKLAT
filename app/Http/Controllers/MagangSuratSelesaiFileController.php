<?php

namespace App\Http\Controllers;

use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratSelesai;
use App\Services\Magang\MagangSuratSelesaiService;
use App\Support\Enums\MagangSuratSelesaiEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * File PDF Surat Keterangan Selesai Magang di disk privat. Lihat/unduh/cetak memakai PDF arsip (tidak digenerate ulang);
 * pratinjau sebelum terbit digenerate sementara dengan data asli dan tidak diarsipkan.
 */
class MagangSuratSelesaiFileController extends Controller
{
    public function preview(Request $request, string $peserta, MagangSuratSelesaiService $service): Response|RedirectResponse
    {
        Gate::authorize('create', MagangSuratSelesai::class);
        $record = MagangPeserta::query()->findOrFail($peserta);

        try {
            $pdf = $service->previewPdf($record->id, (string) $request->query('penandatangan', ''));
        } catch (ValidationException $e) {
            return redirect()->route('magang.surat-selesai.show', $record)
                ->with('surat_selesai_error', collect($e->errors())->flatten()->first() ?? MagangSuratSelesaiService::MSG_PDF_FAILED);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('magang.surat-selesai.show', $record)
                ->with('surat_selesai_error', 'Pratinjau PDF belum dapat dibuat. Silakan coba kembali.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Pratinjau-Surat-Keterangan-Selesai-Magang.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function view(MagangSuratSelesai $surat, MagangSuratSelesaiService $service): StreamedResponse
    {
        Gate::authorize('download', $surat);

        return $this->stream($surat, $service, 'inline');
    }

    public function download(MagangSuratSelesai $surat, MagangSuratSelesaiService $service): StreamedResponse
    {
        Gate::authorize('download', $surat);
        $response = $this->stream($surat, $service, 'attachment');
        $service->recordFileAccess($surat, MagangSuratSelesaiEvent::Downloaded);

        return $response;
    }

    public function print(MagangSuratSelesai $surat, MagangSuratSelesaiService $service): StreamedResponse
    {
        Gate::authorize('download', $surat);
        $response = $this->stream($surat, $service, 'inline');
        $service->recordFileAccess($surat, MagangSuratSelesaiEvent::Printed);

        return $response;
    }

    protected function stream(MagangSuratSelesai $surat, MagangSuratSelesaiService $service, string $disposition): StreamedResponse
    {
        abort_unless($service->fileExists($surat), 404, 'File PDF surat tidak ditemukan.');

        $filename = $surat->downloadFilename();

        return Storage::disk($service->diskName())->response($surat->file_path, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
