<?php

namespace App\Services\Approval;

use App\Models\Application;
use App\Models\ApplicationApproval;
use App\Models\IssuedLetter;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Signatory;
use App\Services\Application\ApplicationAuditService;
use App\Services\Concerns\BaseService;
use App\Services\Settings\LetterheadService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\IssuedLetterStatus;
use App\Support\Enums\LetterType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LetterIssuanceService extends BaseService
{
    public function __construct(
        protected LetterNumberGenerator $numberGenerator,
        protected LetterBodyRenderer $bodyRenderer,
        protected QrCodeGenerator $qrCodeGenerator,
        protected ApplicationAuditService $auditService,
        protected ApplicationMailNotifier $mailNotifier,
        protected LetterheadService $letterheadService,
    ) {}

    public function issue(Application $application, ApplicationApproval $approval): IssuedLetter
    {
        $application->loadMissing(['applicant', 'service', 'issuedLetter']);

        if ($application->issuedLetter) {
            return $application->issuedLetter;
        }

        $template = $this->resolveTemplate($application);
        $signatory = $this->resolveSignatory();
        $letterNumber = $this->numberGenerator->generate($application->service);
        $verificationUuid = (string) Str::uuid();
        $verificationUrl = route('letters.verify', $verificationUuid);

        $disk = config('diklat.letter.disk', 'public');
        $basePath = trim((string) config('diklat.letter.storage_path', 'letters'), '/').'/'.$application->id;
        $qrPath = $this->qrCodeGenerator->storePng($verificationUrl, $basePath);

        $bodyHtml = $this->bodyRenderer->render(
            $template,
            $application,
            $signatory,
            $letterNumber,
            $verificationUrl,
        );

        $pdfBinary = Pdf::loadView('letters.permit-pdf', [
            'application' => $application,
            'letterNumber' => $letterNumber,
            'bodyHtml' => $bodyHtml,
            'signatory' => $signatory,
            'qrPath' => Storage::disk($disk)->path($qrPath),
            'letterheadPath' => $this->letterheadService->absolutePath(),
            'verificationUrl' => $verificationUrl,
            'issuedAt' => now(),
        ])->setPaper('a4')->output();

        $pdfPath = $basePath.'/surat-'.$verificationUuid.'.pdf';
        Storage::disk($disk)->put($pdfPath, $pdfBinary);

        $letter = IssuedLetter::query()->create([
            'application_id' => $application->id,
            'letter_type' => LetterType::Permit->value,
            'letter_template_id' => $template->id,
            'signatory_id' => $signatory->id,
            'approval_id' => $approval->id,
            'letter_number' => $letterNumber,
            'verification_uuid' => $verificationUuid,
            'body_html' => $bodyHtml,
            'pdf_path' => $pdfPath,
            'qr_path' => $qrPath,
            'status' => IssuedLetterStatus::Valid->value,
            'issued_at' => now(),
            'issued_by' => Auth::id(),
        ]);

        $this->auditService->record(
            $application,
            ApplicationActivityType::LetterIssued,
            'Surat izin diterbitkan dengan nomor '.$letterNumber.'.',
            null,
            [
                'letter_id' => $letter->id,
                'letter_number' => $letterNumber,
                'verification_uuid' => $verificationUuid,
            ],
        );

        $this->mailNotifier->sendLetterIssued($application->fresh(['applicant', 'service']), $letter);
        $letter->update(['emailed_at' => now()]);

        $this->auditService->record(
            $application->fresh(),
            ApplicationActivityType::LetterEmailed,
            'Email surat izin dikirim ke '.$application->applicant?->email.'.',
        );

        return $letter->fresh(['signatory', 'template', 'application']);
    }

    /**
     * Generate ulang PDF/body dengan template aktif terbaru.
     * Nomor surat, UUID verifikasi, dan tanggal terbit asli dipertahankan.
     */
    public function regenerate(IssuedLetter|string $letter): IssuedLetter
    {
        $letter = $letter instanceof IssuedLetter
            ? $letter->loadMissing(['application.applicant', 'application.service', 'application.hospitalUnits', 'application.documents.requirement', 'signatory', 'template'])
            : IssuedLetter::query()
                ->with(['application.applicant', 'application.service', 'application.hospitalUnits', 'application.documents.requirement', 'signatory', 'template'])
                ->findOrFail($letter);

        if ($letter->isCompletion()) {
            return app(CompletionLetterService::class)->regenerate($letter);
        }

        $application = $letter->application;
        if (! $application) {
            throw ValidationException::withMessages([
                'letter' => 'Pengajuan untuk surat ini tidak ditemukan.',
            ]);
        }

        $template = $this->resolveTemplate($application);
        $signatory = $letter->signatory && $letter->signatory->is_active
            ? $letter->signatory
            : $this->resolveSignatory();

        $letterNumber = $letter->letter_number;
        $verificationUuid = $letter->verification_uuid;
        $verificationUrl = route('letters.verify', $verificationUuid);
        $issuedAt = $letter->issued_at ?? now();

        $disk = config('diklat.letter.disk', 'public');
        $basePath = trim((string) config('diklat.letter.storage_path', 'letters'), '/').'/'.$application->id;

        $qrPath = $letter->qr_path;
        if (blank($qrPath) || ! Storage::disk($disk)->exists($qrPath)) {
            $qrPath = $this->qrCodeGenerator->storePng($verificationUrl, $basePath);
        }

        $bodyHtml = $this->bodyRenderer->render(
            $template,
            $application,
            $signatory,
            $letterNumber,
            $verificationUrl,
            [],
            $issuedAt,
        );

        $pdfBinary = Pdf::loadView('letters.permit-pdf', [
            'application' => $application,
            'letterNumber' => $letterNumber,
            'bodyHtml' => $bodyHtml,
            'signatory' => $signatory,
            'qrPath' => Storage::disk($disk)->path($qrPath),
            'letterheadPath' => $this->letterheadService->absolutePath(),
            'verificationUrl' => $verificationUrl,
            'issuedAt' => $issuedAt,
        ])->setPaper('a4')->output();

        $oldPdfPath = $letter->pdf_path;
        $pdfPath = $basePath.'/surat-'.$verificationUuid.'.pdf';
        Storage::disk($disk)->put($pdfPath, $pdfBinary);

        if (filled($oldPdfPath) && $oldPdfPath !== $pdfPath && Storage::disk($disk)->exists($oldPdfPath)) {
            Storage::disk($disk)->delete($oldPdfPath);
        }

        $letter->update([
            'letter_template_id' => $template->id,
            'signatory_id' => $signatory->id,
            'body_html' => $bodyHtml,
            'pdf_path' => $pdfPath,
            'qr_path' => $qrPath,
        ]);

        $this->auditService->record(
            $application,
            ApplicationActivityType::LetterRegenerated,
            'Surat '.$letterNumber.' digenerate ulang dengan format template terbaru.',
            null,
            [
                'letter_id' => $letter->id,
                'letter_number' => $letterNumber,
                'letter_template_id' => $template->id,
            ],
        );

        return $letter->fresh(['signatory', 'template', 'application']);
    }

    public function resendEmail(string $letterId): IssuedLetter
    {
        $letter = IssuedLetter::query()
            ->with(['application.applicant', 'application.service'])
            ->findOrFail($letterId);

        if ($letter->isCompletion()) {
            return app(CompletionLetterService::class)->resendEmail($letter);
        }

        $this->mailNotifier->sendLetterIssued($letter->application, $letter);
        $letter->update(['emailed_at' => now()]);

        $this->auditService->record(
            $letter->application,
            ApplicationActivityType::LetterResent,
            'Surat '.$letter->letter_number.' dikirim ulang ke email pemohon.',
        );

        return $letter->fresh();
    }

    public function markDownloaded(string $letterId): IssuedLetter
    {
        $letter = IssuedLetter::query()->with('application')->findOrFail($letterId);
        $letter->increment('download_count');

        $this->auditService->record(
            $letter->application,
            $letter->isCompletion()
                ? ApplicationActivityType::CompletionLetterDownloaded
                : ApplicationActivityType::LetterDownloaded,
            $letter->typeLabel().' '.$letter->letter_number.' diunduh.',
        );

        return $letter->fresh();
    }

    protected function resolveTemplate(Application $application): LetterTemplate
    {
        $template = LetterTemplate::query()
            ->active()
            ->ofLetterType(LetterType::Permit)
            ->where('service_id', $application->service_id)
            ->latest('updated_at')
            ->first();

        if (! $template) {
            $template = LetterTemplate::query()
                ->active()
                ->ofLetterType(LetterType::Permit)
                ->whereNull('service_id')
                ->latest('updated_at')
                ->first();
        }

        if (! $template) {
            throw ValidationException::withMessages([
                'template' => 'Template surat aktif untuk layanan ini belum tersedia. Buat template di Master Data → Template Surat.',
            ]);
        }

        return $template;
    }

    public function resolveSignatory(): Signatory
    {
        $today = now()->toDateString();

        $signatory = Signatory::query()
            ->active()
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today);
            })
            ->orderByDesc('valid_from')
            ->first();

        if (! $signatory) {
            throw ValidationException::withMessages([
                'signatory' => 'Penandatangan aktif tidak ditemukan.',
            ]);
        }

        return $signatory;
    }
}
