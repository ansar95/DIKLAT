<?php

namespace App\Http\Controllers;

use App\Models\IssuedLetter;
use App\Services\Approval\ApprovalService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterFileController extends Controller
{
    public function preview(string $letter, ApprovalService $service): StreamedResponse
    {
        $record = $service->findLetter($letter);
        Gate::authorize('view', $record);

        return $this->stream($record, disposition: 'inline');
    }

    public function download(string $letter, ApprovalService $service): StreamedResponse
    {
        $record = $service->markLetterDownloaded($letter);

        return $this->stream($record, disposition: 'attachment');
    }

    protected function stream(IssuedLetter $letter, string $disposition): StreamedResponse
    {
        $disk = config('diklat.letter.disk', 'public');

        abort_unless(filled($letter->pdf_path) && Storage::disk($disk)->exists($letter->pdf_path), 404, 'File PDF surat tidak ditemukan.');

        $filename = 'Surat-'.str_replace('/', '-', $letter->letter_number).'.pdf';

        return Storage::disk($disk)->response(
            $letter->pdf_path,
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            ],
        );
    }
}
