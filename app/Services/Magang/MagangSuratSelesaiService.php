<?php

namespace App\Services\Magang;

use App\Contracts\Repositories\MagangSuratSelesaiRepositoryInterface;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratSelesai;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Signatory;
use App\Services\Approval\QrCodeGenerator;
use App\Services\Concerns\BaseService;
use App\Services\Magang\Concerns\RunsAfterCommit;
use App\Services\Settings\LetterheadService;
use App\Support\Enums\LetterType;
use App\Support\Enums\MagangSuratSelesaiEvent;
use App\Support\Enums\MagangSuratSelesaiStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Penerbitan Surat Keterangan Selesai Magang: draft, preview data asli, terbit (nomor, UUID, QR, PDF, snapshot,
 * arsip, audit, email), terbit ulang (surat lama tetap tersimpan), pembatalan, unduh/cetak, dan verifikasi publik.
 */
class MagangSuratSelesaiService extends BaseService
{
    use RunsAfterCommit;

    public const MSG_NOT_ELIGIBLE = 'Surat belum dapat diterbitkan. Silakan periksa kembali persyaratan penyelesaian magang.';

    public const MSG_PDF_FAILED = 'Surat berhasil disiapkan tetapi PDF belum dapat dibuat. Silakan coba kembali.';

    public const MSG_NUMBER_FAILED = 'Nomor surat belum dapat dibuat. Silakan hubungi administrator.';

    /** Hasil pengiriman email terakhir: sent / skipped / failed. */
    protected ?string $lastEmailStatus = null;

    public function __construct(
        protected MagangSuratSelesaiRepositoryInterface $repository,
        protected MagangCompletionEligibilityService $eligibility,
        protected MagangSuratSelesaiRenderer $renderer,
        protected MagangSuratSelesaiNumberGenerator $numberGenerator,
        protected MagangSuratSelesaiHistoryRecorder $history,
        protected MagangMailNotifier $mailNotifier,
        protected QrCodeGenerator $qrCodeGenerator,
        protected LetterheadService $letterheadService,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        return $this->repository->paginatePeserta($params);
    }

    /**
     * @return array{total: int, waiting: int, issued: int, not_eligible: int}
     */
    public function summary(): array
    {
        return $this->repository->summary();
    }

    public function findPeserta(string $pesertaId): MagangPeserta
    {
        return $this->repository->findPesertaDetailed($pesertaId);
    }

    public function findByUuid(string $uuid): MagangSuratSelesai
    {
        $surat = $this->repository->findByUuid($uuid);
        abort_if($surat === null, 404);

        return $surat;
    }

    public function campusOptions(): Collection
    {
        return $this->repository->campusOptions();
    }

    public function studyProgramOptions(): Collection
    {
        return $this->repository->studyProgramOptions();
    }

    /**
     * @return list<int>
     */
    public function yearOptions(): array
    {
        return $this->repository->yearOptions();
    }

    /**
     * @return array{eligible: bool, checks: list<array{key: string, label: string, status: string, message: string}>, reason: ?string}
     */
    public function eligibility(MagangPeserta $peserta): array
    {
        return $this->eligibility->canIssueCertificate($peserta);
    }

    public function lastEmailStatus(): ?string
    {
        return $this->lastEmailStatus;
    }

    /**
     * Template aktif jenis Surat Keterangan Selesai Magang; bila lebih dari satu, yang terakhir diperbarui.
     */
    public function activeTemplate(): ?LetterTemplate
    {
        return LetterTemplate::query()
            ->active()
            ->ofLetterType(LetterType::MagangCompletion)
            ->latest('updated_at')
            ->first();
    }

    /**
     * Penandatangan aktif yang masa berlakunya mencakup hari ini.
     *
     * @return EloquentCollection<int, Signatory>
     */
    public function signatoryOptions(): EloquentCollection
    {
        $today = now()->toDateString();

        return Signatory::query()
            ->active()
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today))
            ->orderBy('name')
            ->get();
    }

    /**
     * Simpan/ubah draft surat (template aktif + penandatangan pilihan). Status Siap Diterbitkan bila syarat terpenuhi.
     */
    public function saveDraft(string $pesertaId, string $signatoryId): MagangSuratSelesai
    {
        return $this->transaction(function () use ($pesertaId, $signatoryId) {
            $peserta = $this->repository->lockPeserta($pesertaId);
            $active = $this->repository->lockActive($peserta->id);

            if ($active?->isIssued()) {
                throw ValidationException::withMessages(['surat' => 'Peserta sudah memiliki Surat Keterangan Selesai Magang yang diterbitkan.']);
            }

            $template = $this->requireTemplate();
            $signatory = $this->requireSignatory($signatoryId);
            $eligible = $this->eligibility->canIssueCertificate($peserta)['eligible'];
            $status = $eligible ? MagangSuratSelesaiStatus::ReadyToIssue : MagangSuratSelesaiStatus::Draft;

            $payload = [
                'template_id' => $template->id,
                'template_name' => $template->name,
                'template_version' => $template->version,
                'penandatangan_id' => $signatory->id,
                'status' => $status->value,
                'updated_by' => Auth::id(),
            ];

            if ($active) {
                $changed = $active->template_id !== $template->id || $active->penandatangan_id !== $signatory->id;
                $active->update($payload);

                if ($changed) {
                    $this->history->record(MagangSuratSelesaiEvent::TemplateSelected, $peserta->id, $active->id,
                        'Template "'.$template->name.'" v'.$template->version.' · Penandatangan '.$signatory->name);
                }

                return $active;
            }

            $surat = MagangSuratSelesai::query()->create($payload + [
                'uuid' => (string) Str::uuid(),
                'magang_peserta_id' => $peserta->id,
                'active_key' => $peserta->id,
                'version' => $this->nextVersion($peserta->id),
                'jenis_surat' => LetterType::MagangCompletion->value,
                'created_by' => Auth::id(),
            ]);

            $this->history->record(MagangSuratSelesaiEvent::Created, $peserta->id, $surat->id, 'Status '.$status->label());
            $this->history->record(MagangSuratSelesaiEvent::TemplateSelected, $peserta->id, $surat->id,
                'Template "'.$template->name.'" v'.$template->version.' · Penandatangan '.$signatory->name);

            return $surat;
        }, 'Draft surat keterangan selesai magang disimpan', ['peserta_id' => $pesertaId]);
    }

    /**
     * Preview isi surat dengan data asli peserta (nomor surat dibuat saat terbit).
     *
     * @return array{html: string, template: LetterTemplate, signatory: Signatory}
     */
    public function preview(string $pesertaId, string $signatoryId, bool $log = true): array
    {
        $peserta = $this->repository->findPesertaDetailed($pesertaId);
        $template = $this->requireTemplate();
        $signatory = $this->requireSignatory($signatoryId);

        $variables = $this->renderer->variables($peserta, $this->renderer->signatorySnapshot($signatory), null, Carbon::today());
        $placeholderQr = 'data:image/png;base64,'.base64_encode($this->qrCodeGenerator->pngString(route('letters.verify', 'pratinjau')));
        $html = $this->renderer->render($template->body, $variables, $placeholderQr);

        if ($log) {
            $this->history->record(MagangSuratSelesaiEvent::Previewed, $peserta->id, $peserta->suratSelesaiAktif?->id,
                'Template "'.$template->name.'" v'.$template->version.' · Penandatangan '.$signatory->name);
        }

        return ['html' => $html, 'template' => $template, 'signatory' => $signatory];
    }

    /**
     * PDF pratinjau (tidak diarsipkan) dengan data asli peserta.
     */
    public function previewPdf(string $pesertaId, string $signatoryId): string
    {
        $preview = $this->preview($pesertaId, $signatoryId);
        $qrPath = $this->storeQr(route('letters.verify', 'pratinjau'), 'tmp');

        try {
            return $this->pdfBinary($preview['html'], $this->renderer->signatorySnapshot($preview['signatory']), $qrPath,
                ! $this->renderer->usesQrPlaceholder($preview['template']->body), Carbon::today(), 'PRATINJAU', route('letters.verify', 'pratinjau'));
        } finally {
            $this->disk()->delete($qrPath);
        }
    }

    public function issue(string $pesertaId, string $signatoryId): MagangSuratSelesai
    {
        $this->lastEmailStatus = null;

        return $this->transaction(function () use ($pesertaId, $signatoryId) {
            $peserta = $this->repository->lockPeserta($pesertaId);
            $active = $this->repository->lockActive($peserta->id);

            if ($active?->isIssued()) {
                throw ValidationException::withMessages(['surat' => 'Peserta sudah memiliki Surat Keterangan Selesai Magang yang aktif ('.$active->nomor_surat.'). Gunakan Terbitkan Ulang bila perlu koreksi.']);
            }

            $this->assertEligible($peserta);

            $surat = $this->issueFor($peserta, $this->requireSignatory($signatoryId), $active);

            $this->afterCommit(fn () => $this->sendEmail($surat->id));

            return $surat;
        }, 'Surat keterangan selesai magang diterbitkan', ['peserta_id' => $pesertaId]);
    }

    /**
     * Terbitkan ulang: surat lama dibatalkan (tetap tersimpan dan tertaut), surat baru bernomor baru dengan versi berikutnya.
     */
    public function reissue(string $uuid, string $signatoryId, string $reason): MagangSuratSelesai
    {
        $reason = trim($reason);
        $this->lastEmailStatus = null;

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penerbitan ulang wajib diisi.']);
        }

        return $this->transaction(function () use ($uuid, $signatoryId, $reason) {
            $old = $this->repository->lockByUuid($uuid);

            if (! $old->isIssued()) {
                throw ValidationException::withMessages(['surat' => 'Hanya surat yang berstatus Diterbitkan yang dapat diterbitkan ulang.']);
            }

            $peserta = $this->repository->lockPeserta($old->magang_peserta_id);
            $this->assertEligible($peserta);
            $signatory = $this->requireSignatory($signatoryId);

            $old->update([
                'status' => MagangSuratSelesaiStatus::Cancelled->value,
                'active_key' => null,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => 'Diterbitkan ulang: '.$reason,
                'updated_by' => Auth::id(),
            ]);

            $new = $this->issueFor($peserta, $signatory, null, $old, $reason);
            $old->update(['replaced_by_id' => $new->id]);

            $this->history->record(MagangSuratSelesaiEvent::Reissued, $peserta->id, $old->id,
                'Digantikan oleh '.$new->nomor_surat.' (versi '.$new->version.')', $reason);
            $this->history->record(MagangSuratSelesaiEvent::Reissued, $peserta->id, $new->id,
                'Menggantikan '.$old->nomor_surat.' (versi '.$old->version.')', $reason,
                ['nomor_lama' => $old->nomor_surat, 'nomor_baru' => $new->nomor_surat, 'versi' => $new->version]);

            $this->afterCommit(fn () => $this->sendEmail($new->id));

            return $new;
        }, 'Surat keterangan selesai magang diterbitkan ulang', ['uuid' => $uuid]);
    }

    public function cancel(string $uuid, string $reason): MagangSuratSelesai
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return $this->transaction(function () use ($uuid, $reason) {
            $surat = $this->repository->lockByUuid($uuid);

            if ($surat->isCancelled()) {
                throw ValidationException::withMessages(['surat' => 'Surat ini sudah dibatalkan.']);
            }

            $surat->update([
                'status' => MagangSuratSelesaiStatus::Cancelled->value,
                'active_key' => null,
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancel_reason' => $reason,
                'updated_by' => Auth::id(),
            ]);

            $this->history->record(MagangSuratSelesaiEvent::Cancelled, $surat->magang_peserta_id, $surat->id,
                $surat->nomor_surat ? 'Nomor '.$surat->nomor_surat : 'Draft surat', $reason);

            return $surat;
        }, 'Surat keterangan selesai magang dibatalkan', ['uuid' => $uuid]);
    }

    /**
     * Catat unduhan/cetak lalu kembalikan surat; file diambil dari arsip tanpa generate ulang.
     */
    public function recordFileAccess(MagangSuratSelesai $surat, MagangSuratSelesaiEvent $event): MagangSuratSelesai
    {
        if ($event === MagangSuratSelesaiEvent::Downloaded) {
            $surat->increment('download_count');
        }

        $this->history->record($event, $surat->magang_peserta_id, $surat->id, $surat->nomor_surat);

        return $surat;
    }

    public function fileExists(MagangSuratSelesai $surat): bool
    {
        return $surat->hasPdf() && $this->disk()->exists($surat->file_path);
    }

    public function diskName(): string
    {
        return (string) config('diklat.magang.completion_letter.disk', 'local');
    }

    /**
     * Verifikasi publik berdasarkan UUID. Hanya surat bernomor (terbit/dibatalkan) yang dikenali.
     */
    public function verifyPublic(string $uuid): ?MagangSuratSelesai
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }

        $surat = $this->repository->findByUuid($uuid);

        if (! $surat || blank($surat->nomor_surat) || $surat->isPending()) {
            return null;
        }

        $surat->forceFill([
            'verification_count' => $surat->verification_count + 1,
            'last_verified_at' => now(),
        ])->saveQuietly();

        $this->history->record(MagangSuratSelesaiEvent::Verified, $surat->magang_peserta_id, $surat->id, $surat->nomor_surat);

        return $surat;
    }

    /**
     * Kirim ulang email surat yang sudah terbit.
     */
    public function resendEmail(string $uuid): ?string
    {
        $surat = $this->findByUuid($uuid);

        if (! $surat->isIssued()) {
            throw ValidationException::withMessages(['surat' => 'Hanya surat yang berstatus Diterbitkan yang dapat dikirim.']);
        }

        $this->sendEmail($surat->id);

        return $this->lastEmailStatus;
    }

    protected function issueFor(MagangPeserta $peserta, Signatory $signatory, ?MagangSuratSelesai $draft, ?MagangSuratSelesai $replaces = null, ?string $reissueReason = null): MagangSuratSelesai
    {
        $template = $this->requireTemplate();

        try {
            $nomor = $this->numberGenerator->generate();
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['surat' => self::MSG_NUMBER_FAILED]);
        }

        $uuid = (string) Str::uuid();
        $verificationUrl = route('letters.verify', $uuid);
        $issuedAt = now();
        $tanggalSurat = Carbon::today();
        $signatorySnapshot = $this->renderer->signatorySnapshot($signatory);

        $peserta->load(['suratMasuk.campus', 'studyProgram', 'major', 'educationLevel', 'penempatan', 'penilaianAkhir']);
        $variables = $this->renderer->variables($peserta, $signatorySnapshot, $nomor, $tanggalSurat);
        $period = $this->renderer->period($peserta);

        $storedPaths = [];

        try {
            $qrPath = $this->storeQr($verificationUrl, $peserta->id);
            $storedPaths[] = $qrPath;

            $qrDataUri = 'data:image/png;base64,'.base64_encode((string) $this->disk()->get($qrPath));
            $bodyHtml = $this->renderer->render($template->body, $variables, $qrDataUri);

            try {
                $pdf = $this->pdfBinary($bodyHtml, $signatorySnapshot, $qrPath, ! $this->renderer->usesQrPlaceholder($template->body),
                    $issuedAt, $nomor, $verificationUrl);
            } catch (Throwable $e) {
                report($e);

                throw ValidationException::withMessages(['surat' => self::MSG_PDF_FAILED]);
            }

            $pdfPath = $this->storagePath($peserta->id).'/'.Str::slug(str_replace('/', '-', $nomor)).'-'.Str::random(8).'.pdf';
            $this->disk()->put($pdfPath, $pdf);
            $storedPaths[] = $pdfPath;

            $penilaian = $peserta->penilaianAkhir;
            $payload = [
                'uuid' => $uuid,
                'jenis_surat' => LetterType::MagangCompletion->value,
                'nomor_surat' => $nomor,
                'tanggal_surat' => $tanggalSurat->toDateString(),
                'template_id' => $template->id,
                'template_name' => $template->name,
                'template_version' => $template->version,
                'penandatangan_id' => $signatory->id,
                'penandatangan_snapshot' => $signatorySnapshot,
                'data_snapshot' => array_merge($variables, [
                    'jenis_surat' => LetterType::MagangCompletion->label(),
                    'jeda_hari' => $period['gap_days'],
                    'template_id' => $template->id,
                    'template_version' => $template->version,
                    'uuid' => $uuid,
                    'verification_url' => $verificationUrl,
                ]),
                'body_html' => $bodyHtml,
                'tanggal_mulai' => $period['start']?->toDateString(),
                'tanggal_selesai' => $period['end']?->toDateString(),
                'total_durasi_hari' => $period['days'],
                'nilai_akhir' => $penilaian?->final_score,
                'predikat' => $variables['predikat'] !== '-' ? $variables['predikat'] : null,
                'status' => MagangSuratSelesaiStatus::Issued->value,
                'file_path' => $pdfPath,
                'qr_path' => $qrPath,
                'verification_url' => $verificationUrl,
                'issued_at' => $issuedAt,
                'issued_by' => Auth::id(),
                'active_key' => $peserta->id,
                'updated_by' => Auth::id(),
            ];

            $templateChanged = ! $draft || $draft->template_id !== $template->id || $draft->penandatangan_id !== $signatory->id;

            if ($draft) {
                $draft->update($payload);
                $surat = $draft;
            } else {
                $surat = MagangSuratSelesai::query()->create($payload + [
                    'magang_peserta_id' => $peserta->id,
                    'version' => $this->nextVersion($peserta->id),
                    'replaces_id' => $replaces?->id,
                    'reissue_reason' => $reissueReason,
                    'created_by' => Auth::id(),
                ]);

                if (! $replaces) {
                    $this->history->record(MagangSuratSelesaiEvent::Created, $peserta->id, $surat->id, 'Disiapkan saat penerbitan');
                }
            }

            if ($templateChanged) {
                $this->history->record(MagangSuratSelesaiEvent::TemplateSelected, $peserta->id, $surat->id,
                    'Template "'.$template->name.'" v'.$template->version.' · Penandatangan '.$signatory->name);
            }
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->disk()->delete($path);
            }

            throw $e;
        }

        $this->history->record(MagangSuratSelesaiEvent::Issued, $peserta->id, $surat->id, 'Nomor '.$nomor, null, [
            'nomor_surat' => $nomor,
            'template' => $template->name.' v'.$template->version,
            'penandatangan' => $signatory->name,
        ]);
        $this->history->record(MagangSuratSelesaiEvent::PdfGenerated, $peserta->id, $surat->id, 'PDF A4 diarsipkan');

        return $surat;
    }

    /**
     * Email surat (lampiran PDF arsip) ke peserta dan akun portal. Kegagalan tidak membatalkan penerbitan.
     */
    protected function sendEmail(string $suratId): void
    {
        $surat = MagangSuratSelesai::query()->with(['peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram'])->find($suratId);

        if (! $surat) {
            return;
        }

        try {
            $attachment = $this->fileExists($surat) ? $this->disk()->path($surat->file_path) : null;
            $recipients = $this->mailNotifier->sendCompletionLetter($surat, $attachment);

            if ($recipients === []) {
                $this->lastEmailStatus = 'skipped';

                return;
            }

            $surat->forceFill(['emailed_at' => now()])->saveQuietly();
            $this->history->record(MagangSuratSelesaiEvent::Emailed, $surat->magang_peserta_id, $surat->id, implode(', ', $recipients));
            $this->lastEmailStatus = 'sent';
        } catch (Throwable $e) {
            Log::warning('Email surat keterangan selesai magang gagal dikirim', ['surat_id' => $suratId, 'error' => $e->getMessage()]);
            $this->history->record(MagangSuratSelesaiEvent::EmailFailed, $surat->magang_peserta_id, $surat->id, 'Email gagal dikirim');
            $this->lastEmailStatus = 'failed';
        }
    }

    protected function assertEligible(MagangPeserta $peserta): void
    {
        $result = $this->eligibility->canIssueCertificate($peserta);

        if (! $result['eligible']) {
            throw ValidationException::withMessages(['surat' => [self::MSG_NOT_ELIGIBLE, $result['reason']]]);
        }
    }

    protected function requireTemplate(): LetterTemplate
    {
        return $this->activeTemplate()
            ?? throw ValidationException::withMessages(['surat' => 'Template Surat Keterangan Selesai Magang yang aktif belum tersedia. Silakan aktifkan template melalui Master Template Surat.']);
    }

    protected function requireSignatory(string $signatoryId): Signatory
    {
        return $this->signatoryOptions()->firstWhere('id', $signatoryId)
            ?? throw ValidationException::withMessages(['penandatangan_id' => 'Pilih penandatangan yang aktif.']);
    }

    protected function nextVersion(string $pesertaId): int
    {
        return (int) MagangSuratSelesai::withTrashed()->where('magang_peserta_id', $pesertaId)->max('version') + 1;
    }

    /**
     * @param  array<string, mixed>  $signatory
     */
    protected function pdfBinary(string $bodyHtml, array $signatory, ?string $qrPath, bool $footerQr, Carbon $issuedAt, string $letterNumber, string $verificationUrl): string
    {
        return Pdf::loadView('letters.permit-pdf', [
            'letterheadPath' => $this->letterheadService->absolutePath(),
            'bodyHtml' => $bodyHtml,
            'signatory' => (object) $signatory,
            'qrPath' => $qrPath ? $this->disk()->path($qrPath) : null,
            'showFooterQr' => $footerQr,
            'issuedAt' => $issuedAt,
            'verificationUrl' => $verificationUrl,
            'letterNumber' => $letterNumber,
        ])->setPaper('a4', 'portrait')->output();
    }

    protected function storeQr(string $content, string $folder): string
    {
        return $this->qrCodeGenerator->storePng($content, $this->storagePath($folder), $this->diskName());
    }

    protected function storagePath(string $folder): string
    {
        return trim((string) config('diklat.magang.completion_letter.storage_path', 'magang/surat-selesai'), '/').'/'.$folder;
    }

    protected function disk(): FilesystemAdapter
    {
        return Storage::disk($this->diskName());
    }
}
