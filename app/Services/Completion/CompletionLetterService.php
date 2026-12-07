<?php

namespace App\Services\Completion;

use App\Models\ActivityCompletion;
use App\Models\Application;
use App\Models\IssuedLetter;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Signatory;
use App\Services\Application\ApplicationAuditService;
use App\Services\Approval\LetterBodyRenderer;
use App\Services\Approval\LetterIssuanceService;
use App\Services\Approval\LetterNumberGenerator;
use App\Services\Approval\QrCodeGenerator;
use App\Services\Concerns\BaseService;
use App\Services\Settings\LetterheadService;
use App\Services\Verification\ApplicationMailNotifier;
use App\Support\Enums\ApplicationActivityType;
use App\Support\Enums\IssuedLetterStatus;
use App\Support\Enums\LetterType;
use App\Support\IndonesianDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompletionLetterService extends BaseService
{
    public function __construct(
        protected LetterNumberGenerator $numberGenerator,
        protected LetterBodyRenderer $bodyRenderer,
        protected QrCodeGenerator $qrCodeGenerator,
        protected LetterIssuanceService $letterIssuanceService,
        protected LetterheadService $letterheadService,
        protected ApplicationAuditService $auditService,
        protected ApplicationMailNotifier $mailNotifier,
    ) {}

    public function issue(ActivityCompletion $completion): IssuedLetter
    {
        $completion->loadMissing(['application.applicant', 'application.service', 'application.issuedLetter', 'hospitalUnits', 'letter']);

        if ($completion->letter) {
            return $completion->letter;
        }

        $application = $completion->application;
        $template = $this->resolveTemplate($application);
        $signatory = $this->letterIssuanceService->resolveSignatory();
        $letterNumber = $this->numberGenerator->generateForCompletion($application->service);
        $verificationUuid = (string) Str::uuid();
        $issuedAt = now();

        [$bodyHtml, $pdfPath, $qrPath] = $this->render(
            $completion,
            $template,
            $signatory,
            $letterNumber,
            $verificationUuid,
            $issuedAt,
        );

        $letter = IssuedLetter::query()->create([
            'application_id' => $application->id,
            'letter_type' => LetterType::Completion->value,
            'letter_template_id' => $template->id,
            'signatory_id' => $signatory->id,
            'activity_completion_id' => $completion->id,
            'letter_number' => $letterNumber,
            'verification_uuid' => $verificationUuid,
            'body_html' => $bodyHtml,
            'pdf_path' => $pdfPath,
            'qr_path' => $qrPath,
            'status' => IssuedLetterStatus::Valid->value,
            'issued_at' => $issuedAt,
            'issued_by' => Auth::id(),
        ]);

        $this->auditService->record(
            $application,
            ApplicationActivityType::CompletionLetterIssued,
            'Surat keterangan selesai diterbitkan dengan nomor '.$letterNumber.'.',
            null,
            [
                'letter_id' => $letter->id,
                'letter_number' => $letterNumber,
                'verification_uuid' => $verificationUuid,
            ],
        );

        $this->sendEmail($application, $letter);

        return $letter->fresh(['signatory', 'template', 'application']);
    }

    /**
     * Generate ulang PDF dengan template aktif terbaru; nomor, UUID, dan tanggal terbit tetap.
     */
    public function regenerate(IssuedLetter $letter): IssuedLetter
    {
        $letter->loadMissing(['application.applicant', 'application.service', 'signatory', 'activityCompletion.hospitalUnits']);

        $completion = $letter->activityCompletion;
        $application = $letter->application;

        if (! $completion || ! $application) {
            throw ValidationException::withMessages([
                'letter' => 'Data penyelesaian kegiatan untuk surat ini tidak ditemukan.',
            ]);
        }

        $template = $this->resolveTemplate($application);
        $signatory = $letter->signatory && $letter->signatory->is_active
            ? $letter->signatory
            : $this->letterIssuanceService->resolveSignatory();

        $oldPdfPath = $letter->pdf_path;
        [$bodyHtml, $pdfPath, $qrPath] = $this->render(
            $completion,
            $template,
            $signatory,
            $letter->letter_number,
            $letter->verification_uuid,
            $letter->issued_at ?? now(),
            $letter->qr_path,
        );

        $disk = $this->disk();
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
            'Surat keterangan selesai '.$letter->letter_number.' digenerate ulang dengan template terbaru.',
            null,
            ['letter_id' => $letter->id, 'letter_template_id' => $template->id],
        );

        return $letter->fresh(['signatory', 'template', 'application']);
    }

    public function resendEmail(IssuedLetter $letter): IssuedLetter
    {
        $letter->loadMissing(['application.applicant', 'application.service']);
        $this->sendEmail($letter->application, $letter);

        return $letter->fresh();
    }

    protected function sendEmail(Application $application, IssuedLetter $letter): void
    {
        $this->mailNotifier->sendCompletionLetterIssued($application->fresh(['applicant', 'service']), $letter);
        $letter->update(['emailed_at' => now()]);

        $this->auditService->record(
            $application,
            ApplicationActivityType::CompletionLetterEmailed,
            'Email surat keterangan selesai dikirim ke '.($application->applicant?->email ?? '-').'.',
        );
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    protected function render(
        ActivityCompletion $completion,
        LetterTemplate $template,
        Signatory $signatory,
        string $letterNumber,
        string $verificationUuid,
        CarbonInterface $issuedAt,
        ?string $existingQrPath = null,
    ): array {
        $application = $completion->application;
        $disk = $this->disk();
        $verificationUrl = route('letters.verify', $verificationUuid);
        $basePath = trim((string) config('diklat.letter.storage_path', 'letters'), '/').'/'.$application->id;

        $qrPath = $existingQrPath;
        if (blank($qrPath) || ! Storage::disk($disk)->exists($qrPath)) {
            $qrPath = $this->qrCodeGenerator->storePng($verificationUrl, $basePath);
        }

        $bodyHtml = $this->bodyRenderer->render(
            $template,
            $application,
            $signatory,
            $letterNumber,
            $verificationUrl,
            $this->variables($completion, $issuedAt),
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

        $pdfPath = $basePath.'/surat-keterangan-selesai-'.$verificationUuid.'.pdf';
        Storage::disk($disk)->put($pdfPath, $pdfBinary);

        return [$bodyHtml, $pdfPath, $qrPath];
    }

    /**
     * @return array<string, string>
     */
    public function variables(ActivityCompletion $completion, CarbonInterface $issuedAt): array
    {
        $completion->loadMissing(['application.issuedLetter', 'hospitalUnits']);
        $application = $completion->application;
        $permit = $application->issuedLetter;
        $isData = $application->isDataCollection();

        $title = (string) ($completion->title ?: $application->title ?: '-');
        $start = IndonesianDate::long($completion->start_date);
        $end = IndonesianDate::long($completion->end_date);
        $unit = $completion->hospitalUnits->pluck('name')->filter()->implode(', ')
            ?: ($application->hospitalUnits->pluck('name')->filter()->implode(', ') ?: '-');

        return [
            'judul_surat' => $isData
                ? 'SURAT KETERANGAN TELAH SELESAI MELAKSANAKAN PENGAMBILAN DATA'
                : 'SURAT KETERANGAN TELAH SELESAI MELAKSANAKAN PENELITIAN',
            'jenis_kegiatan' => $application->activityTypeLabel(),
            'judul_penelitian' => $title,
            'judul_penelitian_quoted' => '"'.mb_strtoupper($title).'"',
            'judul_kegiatan' => $title,
            'judul' => $title,
            'unit_pelaksanaan' => $unit,
            'tanggal_mulai_pelaksanaan' => $start,
            'tanggal_selesai_pelaksanaan' => $end,
            'tanggal_pelaksanaan' => $start === $end ? $start : $start.' s.d. '.$end,
            'jenis_data' => filled($completion->data_types) ? (string) $completion->data_types : '-',
            'keterangan_pelaksanaan' => filled($completion->implementation_notes) ? (string) $completion->implementation_notes : '-',
            'nomor_surat_izin' => $permit?->letter_number ?? '-',
            'tanggal_surat_izin' => IndonesianDate::long($permit?->issued_at),
            'tanggal_surat_keterangan' => IndonesianDate::long($issuedAt),
        ];
    }

    protected function resolveTemplate(Application $application): LetterTemplate
    {
        $template = LetterTemplate::query()
            ->active()
            ->ofLetterType(LetterType::Completion)
            ->where('service_id', $application->service_id)
            ->latest('updated_at')
            ->first()
            ?? LetterTemplate::query()
                ->active()
                ->ofLetterType(LetterType::Completion)
                ->whereNull('service_id')
                ->latest('updated_at')
                ->first();

        if (! $template) {
            throw ValidationException::withMessages([
                'template' => 'Template Surat Keterangan Selesai yang aktif belum tersedia. Buat template di Master Data → Template Surat dengan jenis "Surat Keterangan Selesai".',
            ]);
        }

        return $template;
    }

    protected function disk(): string
    {
        return (string) config('diklat.letter.disk', 'public');
    }
}
