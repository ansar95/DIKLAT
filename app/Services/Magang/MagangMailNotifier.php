<?php

namespace App\Services\Magang;

use App\Mail\TemplatedApplicationMail;
use App\Models\Magang\MagangOrientasiPeserta;
use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSeminarJadwalPeserta;
use App\Models\Magang\MagangSeminarPengajuan;
use App\Models\Magang\MagangSuratSelesai;
use App\Models\Magang\MagangTagihan;
use App\Services\Concerns\BaseService;
use App\Services\Mail\EmailTemplateRenderer;
use App\Support\IndonesianDate;
use Illuminate\Support\Facades\Mail;

/**
 * Email status pendaftaran magang kepada peserta, isi diambil dari Master Template Email.
 */
class MagangMailNotifier extends BaseService
{
    public function __construct(
        protected EmailTemplateRenderer $renderer,
    ) {}

    public function sendReceived(MagangPeserta $peserta): void
    {
        $this->send($peserta, 'MAGANG_VERIFICATION_RECEIVED', [
            'catatan' => '-',
            'instruksi' => 'Data dan dokumen pendaftaran Anda sedang diperiksa oleh petugas DIKLAT. Informasi hasil verifikasi akan dikirim melalui email ini.',
        ]);
    }

    public function sendRevisionRequired(MagangPeserta $peserta, string $notes): void
    {
        $this->send($peserta, 'MAGANG_REVISION_REQUIRED', [
            'catatan' => nl2br(e($notes)),
            'instruksi' => 'Silakan perbaiki data/dokumen yang diminta dan sampaikan kepada pihak institusi atau bagian DIKLAT yang melakukan pendaftaran. Dokumen yang telah disetujui tidak perlu diunggah ulang.',
        ]);
    }

    public function sendRejected(MagangPeserta $peserta, string $reason): void
    {
        $this->send($peserta, 'MAGANG_REJECTED', [
            'catatan' => nl2br(e($reason)),
            'instruksi' => 'Silakan hubungi bagian DIKLAT RSUD Daya atau institusi Anda untuk informasi lebih lanjut.',
        ]);
    }

    public function sendApproved(MagangPeserta $peserta): void
    {
        $this->send($peserta, 'MAGANG_VERIFICATION_APPROVED', [
            'catatan' => filled($peserta->verification_notes) ? nl2br(e($peserta->verification_notes)) : '-',
            'instruksi' => 'Pendaftaran Anda telah lolos verifikasi. Informasi tahap selanjutnya akan disampaikan oleh bagian DIKLAT.',
        ]);
    }

    public function sendTariffDetermined(MagangTagihan $tagihan): void
    {
        $this->sendPayment($tagihan, 'MAGANG_TARIFF_DETERMINED', [
            'catatan' => filled($tagihan->notes) ? nl2br(e($tagihan->notes)) : '-',
            'instruksi' => 'Tarif magang telah ditetapkan. Invoice pembayaran diterbitkan dan dapat dilihat melalui portal permohonan magang.',
        ]);
    }

    public function sendInvoiceIssued(MagangTagihan $tagihan): void
    {
        $this->sendPayment($tagihan, 'MAGANG_INVOICE_ISSUED', [
            'catatan' => '-',
            'instruksi' => 'Silakan lakukan pembayaran ke rekening di atas sebelum tanggal jatuh tempo, lalu unggah bukti pembayaran melalui portal permohonan magang.',
        ]);
    }

    public function sendPaymentReceived(MagangTagihan $tagihan): void
    {
        $this->sendPayment($tagihan, 'MAGANG_PAYMENT_RECEIVED', [
            'catatan' => '-',
            'instruksi' => 'Bukti pembayaran telah kami terima dan sedang diverifikasi oleh petugas. Hasil verifikasi akan dikirim melalui email.',
        ]);
    }

    public function sendPaymentRevisionRequired(MagangTagihan $tagihan, string $notes): void
    {
        $this->sendPayment($tagihan, 'MAGANG_PAYMENT_REVISION_REQUIRED', [
            'catatan' => nl2br(e($notes)),
            'instruksi' => 'Silakan unggah ulang bukti pembayaran yang benar melalui portal permohonan magang.',
        ]);
    }

    public function sendPaymentRejected(MagangTagihan $tagihan, string $reason): void
    {
        $this->sendPayment($tagihan, 'MAGANG_PAYMENT_REJECTED', [
            'catatan' => nl2br(e($reason)),
            'instruksi' => 'Pembayaran tidak dapat diterima. Silakan periksa kembali pembayaran Anda dan unggah bukti yang sah melalui portal, atau hubungi bagian DIKLAT RSUD Daya.',
        ]);
    }

    public function sendPaymentApproved(MagangTagihan $tagihan): void
    {
        $this->sendPayment($tagihan, 'MAGANG_PAYMENT_APPROVED', [
            'catatan' => '-',
            'instruksi' => 'Pembayaran telah lunas. Peserta siap dijadwalkan orientasi; informasi jadwal akan disampaikan oleh bagian DIKLAT.',
        ]);
    }

    public function sendOrientationScheduled(MagangOrientasiPeserta $row): void
    {
        $this->sendOrientation($row, 'MAGANG_ORIENTATION_SCHEDULED', [
            'instruksi' => 'Mohon hadir tepat waktu di lokasi orientasi dengan membawa identitas diri. Informasi penempatan akan disampaikan setelah orientasi selesai.',
        ]);
    }

    public function sendOrientationUpdated(MagangOrientasiPeserta $row, string $previousSchedule, ?string $changeNote = null): void
    {
        $this->sendOrientation($row, 'MAGANG_ORIENTATION_UPDATED', [
            'jadwal_sebelumnya' => e($previousSchedule),
            'alasan' => filled($changeNote) ? nl2br(e($changeNote)) : '-',
            'instruksi' => 'Mohon perhatikan perubahan jadwal orientasi di atas.',
        ]);
    }

    public function sendOrientationCancelled(MagangOrientasiPeserta $row, string $reason): void
    {
        $this->sendOrientation($row, 'MAGANG_ORIENTATION_CANCELLED', [
            'alasan' => nl2br(e($reason)),
            'instruksi' => 'Jadwal orientasi pengganti akan diinformasikan kembali oleh bagian DIKLAT RSUD Daya.',
        ]);
    }

    public function sendOrientationRescheduled(MagangOrientasiPeserta $row, string $previousSchedule): void
    {
        $this->sendOrientation($row, 'MAGANG_ORIENTATION_RESCHEDULED', [
            'jadwal_sebelumnya' => e($previousSchedule),
            'instruksi' => 'Anda dijadwalkan ulang untuk mengikuti orientasi magang pada jadwal baru di atas. Mohon hadir tepat waktu.',
        ]);
    }

    public function sendPlacementAssigned(MagangPenempatan $penempatan): void
    {
        $this->sendPlacement($penempatan, 'MAGANG_PLACEMENT_ASSIGNED', [
            'instruksi' => 'Silakan melapor kepada Clinical Instructor (CI) di ruangan penempatan pada tanggal mulai periode.',
        ]);
    }

    public function sendPlacementUpdated(MagangPenempatan $penempatan, string $previous, ?string $changeNote = null): void
    {
        $this->sendPlacement($penempatan, 'MAGANG_PLACEMENT_UPDATED', [
            'penempatan_sebelumnya' => e($previous),
            'alasan' => filled($changeNote) ? nl2br(e($changeNote)) : '-',
            'instruksi' => 'Mohon perhatikan perubahan penempatan magang di atas.',
        ]);
    }

    public function sendPlacementCancelled(MagangPenempatan $penempatan, string $reason): void
    {
        $this->sendPlacement($penempatan, 'MAGANG_PLACEMENT_CANCELLED', [
            'alasan' => nl2br(e($reason)),
            'instruksi' => 'Informasi penempatan pengganti akan disampaikan oleh bagian DIKLAT RSUD Daya.',
        ]);
    }

    public function sendSeminarSubmitted(MagangSeminarPengajuan $pengajuan): void
    {
        $this->sendSeminar($pengajuan, 'MAGANG_SEMINAR_SUBMITTED', [
            'instruksi' => 'Pengajuan seminar telah kami terima dan akan diverifikasi oleh petugas DIKLAT. Seminar bersifat opsional.',
        ]);
    }

    public function sendSeminarRevisionRequired(MagangSeminarPengajuan $pengajuan, string $notes): void
    {
        $this->sendSeminar($pengajuan, 'MAGANG_SEMINAR_REVISION_REQUIRED', [
            'catatan' => nl2br(e($notes)),
            'instruksi' => 'Silakan perbaiki pengajuan seminar sesuai catatan di atas lalu ajukan kembali melalui portal permohonan magang.',
        ]);
    }

    public function sendSeminarRejected(MagangSeminarPengajuan $pengajuan, string $reason): void
    {
        $this->sendSeminar($pengajuan, 'MAGANG_SEMINAR_REJECTED', [
            'catatan' => nl2br(e($reason)),
            'instruksi' => 'Seminar bersifat opsional. Proses penyelesaian magang tetap dapat dilanjutkan; hubungi bagian DIKLAT RSUD Daya untuk informasi lebih lanjut.',
        ]);
    }

    public function sendSeminarApproved(MagangSeminarPengajuan $pengajuan): void
    {
        $this->sendSeminar($pengajuan, 'MAGANG_SEMINAR_APPROVED', [
            'instruksi' => 'Pengajuan seminar disetujui. Jadwal seminar akan diinformasikan oleh bagian DIKLAT RSUD Daya.',
        ]);
    }

    public function sendSeminarScheduled(MagangSeminarJadwalPeserta $row, ?string $previousSchedule = null): void
    {
        $this->sendSeminarSchedule($row, 'MAGANG_SEMINAR_SCHEDULED', [
            'jadwal_sebelumnya' => filled($previousSchedule) ? e($previousSchedule) : '-',
            'instruksi' => 'Mohon hadir tepat waktu di lokasi seminar dengan membawa materi presentasi.',
        ]);
    }

    public function sendSeminarScheduleUpdated(MagangSeminarJadwalPeserta $row, string $previousSchedule, ?string $changeNote = null): void
    {
        $this->sendSeminarSchedule($row, 'MAGANG_SEMINAR_UPDATED', [
            'jadwal_sebelumnya' => e($previousSchedule),
            'alasan' => filled($changeNote) ? nl2br(e($changeNote)) : '-',
            'instruksi' => 'Mohon perhatikan perubahan jadwal seminar di atas.',
        ]);
    }

    public function sendSeminarCancelled(MagangSeminarJadwalPeserta $row, string $reason): void
    {
        $this->sendSeminarSchedule($row, 'MAGANG_SEMINAR_CANCELLED', [
            'alasan' => nl2br(e($reason)),
            'instruksi' => 'Jadwal seminar pengganti akan diinformasikan kembali oleh bagian DIKLAT RSUD Daya.',
        ]);
    }

    public function sendSeminarCompleted(MagangSeminarJadwalPeserta $row): void
    {
        $this->sendSeminarSchedule($row, 'MAGANG_SEMINAR_COMPLETED', [
            'instruksi' => 'Seminar magang telah selesai dilaksanakan. Proses dapat dilanjutkan ke tahap Surat Keterangan Selesai Magang.',
        ]);
    }

    /**
     * Email pengajuan seminar ke peserta dan akun portal permohonan.
     *
     * @param  array<string, string>  $extra
     */
    protected function sendSeminar(MagangSeminarPengajuan $pengajuan, string $code, array $extra): void
    {
        $pengajuan->loadMissing(['peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram']);

        if (! $pengajuan->peserta) {
            return;
        }

        $this->queueToSeminarRecipients($pengajuan->peserta, $code, array_merge([
            'judul_seminar' => e($pengajuan->title ?? '-'),
            'tanggal_pengajuan' => $pengajuan->submitted_at?->translatedFormat('d F Y H:i') ?? '-',
            'status' => $pengajuan->status?->label() ?? '',
            'catatan' => '-',
        ], $extra));
    }

    /**
     * Email jadwal seminar ke peserta dan akun portal permohonan.
     *
     * @param  array<string, string>  $extra
     */
    protected function sendSeminarSchedule(MagangSeminarJadwalPeserta $row, string $code, array $extra): void
    {
        $row->loadMissing(['jadwal', 'pengajuan', 'peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram']);
        $jadwal = $row->jadwal;

        if (! $row->peserta || ! $jadwal) {
            return;
        }

        $this->queueToSeminarRecipients($row->peserta, $code, array_merge([
            'judul_seminar' => e($row->pengajuan?->title ?? '-'),
            'kode_seminar' => $jadwal->code,
            'tanggal' => $jadwal->formattedDate(),
            'waktu' => $jadwal->timeRange(),
            'lokasi' => e($jadwal->location),
            'catatan' => filled($jadwal->notes) ? nl2br(e($jadwal->notes)) : '-',
            'status' => $jadwal->status?->label() ?? '',
            'jadwal_sebelumnya' => '-',
            'alasan' => '-',
        ], $extra));
    }

    /**
     * Surat Keterangan Selesai Magang (lampiran PDF arsip) ke peserta dan akun portal permohonan.
     *
     * @return list<string> alamat email yang dikirimi; kosong bila tidak ada email atau template nonaktif
     */
    public function sendCompletionLetter(MagangSuratSelesai $surat, ?string $attachmentPath): array
    {
        $surat->loadMissing(['peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram']);
        $peserta = $surat->peserta;

        if (! $peserta) {
            return [];
        }

        $recipients = collect([$peserta->email, $peserta->suratMasuk?->portalUser?->email])
            ->filter()
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            return [];
        }

        $rendered = $this->renderer->render('MAGANG_SURAT_SELESAI_ISSUED', [
            'nama_peserta' => e($peserta->full_name),
            'nomor_registrasi' => $peserta->registration_number,
            'institusi' => e($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => e($peserta->studyProgram?->name ?? '-'),
            'nomor_surat' => e((string) $surat->nomor_surat),
            'tanggal_surat' => IndonesianDate::long($surat->tanggal_surat),
            'periode_magang' => $surat->periodLabel(),
            'url_verifikasi' => (string) $surat->verification_url,
        ]);

        if (! $rendered) {
            return [];
        }

        $attachments = $attachmentPath
            ? [['path' => $attachmentPath, 'name' => $surat->downloadFilename(), 'mime' => 'application/pdf']]
            : [];

        foreach ($recipients as $email) {
            Mail::to($email)->queue(new TemplatedApplicationMail($rendered['subject'], $rendered['body'], $attachments));
        }

        return $recipients->all();
    }

    /**
     * @param  array<string, string>  $vars
     */
    protected function queueToSeminarRecipients(MagangPeserta $peserta, string $code, array $vars): void
    {
        $recipients = collect([$peserta->email, $peserta->suratMasuk?->portalUser?->email])
            ->filter()
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        $rendered = $this->renderer->render($code, array_merge([
            'nama_peserta' => e($peserta->full_name),
            'nomor_registrasi' => $peserta->registration_number,
            'institusi' => e($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => e($peserta->studyProgram?->name ?? '-'),
            'masa_magang' => $peserta->internshipPeriodLabel(),
            'url_portal' => route('magang.portal.index'),
        ], $vars));

        if (! $rendered) {
            return;
        }

        foreach ($recipients as $email) {
            Mail::to($email)->queue(new TemplatedApplicationMail($rendered['subject'], $rendered['body']));
        }
    }

    /**
     * Email penempatan magang ke peserta.
     *
     * @param  array<string, string>  $extra
     */
    protected function sendPlacement(MagangPenempatan $penempatan, string $code, array $extra): void
    {
        $penempatan->loadMissing(['ruangan', 'ci', 'peserta.suratMasuk.campus', 'peserta.studyProgram']);
        $peserta = $penempatan->peserta;

        if (! $peserta || blank($peserta->email)) {
            return;
        }

        $rendered = $this->renderer->render($code, array_merge([
            'nama_peserta' => e($peserta->full_name),
            'nomor_registrasi' => $peserta->registration_number,
            'institusi' => e($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => e($peserta->studyProgram?->name ?? '-'),
            'periode' => $penempatan->periodLabel().' ('.$penempatan->dateRange().')',
            'tanggal_mulai' => $penempatan->start_date->translatedFormat('l, d F Y'),
            'tanggal_selesai' => $penempatan->end_date->translatedFormat('l, d F Y'),
            'ruangan' => e($penempatan->ruangan?->name ?? '-'),
            'ci' => e($penempatan->ci?->name ?? '-'),
            'catatan' => filled($penempatan->notes) ? nl2br(e($penempatan->notes)) : '-',
            'masa_magang' => $peserta->internshipPeriodLabel(),
            'penempatan_sebelumnya' => '-',
            'alasan' => '-',
        ], $extra));

        if (! $rendered) {
            return;
        }

        Mail::to($peserta->email)->queue(new TemplatedApplicationMail($rendered['subject'], $rendered['body']));
    }

    /**
     * Email jadwal orientasi ke peserta.
     *
     * @param  array<string, string>  $extra
     */
    protected function sendOrientation(MagangOrientasiPeserta $row, string $code, array $extra): void
    {
        $row->loadMissing(['orientasi', 'peserta.suratMasuk.campus', 'peserta.studyProgram']);
        $peserta = $row->peserta;
        $orientasi = $row->orientasi;

        if (! $peserta || ! $orientasi || blank($peserta->email)) {
            return;
        }

        $rendered = $this->renderer->render($code, array_merge([
            'nama_peserta' => e($peserta->full_name),
            'nomor_registrasi' => $peserta->registration_number,
            'institusi' => e($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => e($peserta->studyProgram?->name ?? '-'),
            'kode_orientasi' => $orientasi->code,
            'judul_orientasi' => e($orientasi->title),
            'tanggal' => $orientasi->formattedDate(),
            'waktu' => $orientasi->timeRange(),
            'lokasi' => e($orientasi->location),
            'catatan' => filled($orientasi->notes) ? nl2br(e($orientasi->notes)) : '-',
            'status' => $orientasi->status?->label() ?? '',
            'jadwal_sebelumnya' => '-',
            'alasan' => '-',
        ], $extra));

        if (! $rendered) {
            return;
        }

        Mail::to($peserta->email)->queue(new TemplatedApplicationMail($rendered['subject'], $rendered['body']));
    }

    /**
     * Email tagihan/pembayaran ke peserta dan akun portal permohonan.
     *
     * @param  array<string, string>  $extra
     */
    protected function sendPayment(MagangTagihan $tagihan, string $code, array $extra): void
    {
        $tagihan->loadMissing(['peserta.suratMasuk.campus', 'peserta.suratMasuk.portalUser', 'peserta.studyProgram']);
        $peserta = $tagihan->peserta;

        if (! $peserta) {
            return;
        }

        $recipients = collect([$peserta->email, $peserta->suratMasuk?->portalUser?->email])
            ->filter()
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        $rendered = $this->renderer->render($code, array_merge([
            'nama_peserta' => e($peserta->full_name),
            'nomor_registrasi' => $peserta->registration_number,
            'institusi' => e($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => e($peserta->studyProgram?->name ?? '-'),
            'nomor_surat' => e($peserta->suratMasuk?->letter_number ?? '-'),
            'nomor_invoice' => $tagihan->invoice_number,
            'nama_tarif' => e($tagihan->tariff_name),
            'nominal' => $tagihan->formattedAmount(),
            'status' => $tagihan->status?->label() ?? '',
            'jatuh_tempo' => $tagihan->due_date?->translatedFormat('d F Y') ?? '-',
            'nama_bank' => e($tagihan->bank_name ?? '-'),
            'nomor_rekening' => e($tagihan->account_number ?? '-'),
            'atas_nama' => e($tagihan->account_holder ?? '-'),
            'url_portal' => route('magang.portal.index'),
        ], $extra));

        if (! $rendered) {
            return;
        }

        foreach ($recipients as $email) {
            Mail::to($email)->queue(new TemplatedApplicationMail($rendered['subject'], $rendered['body']));
        }
    }

    /**
     * @param  array<string, string>  $extra
     */
    protected function send(MagangPeserta $peserta, string $code, array $extra): void
    {
        if (blank($peserta->email)) {
            return;
        }

        $peserta->loadMissing(['suratMasuk.campus', 'studyProgram']);

        $rendered = $this->renderer->render($code, array_merge([
            'nama_peserta' => e($peserta->full_name),
            'nomor_registrasi' => $peserta->registration_number,
            'status' => $peserta->status?->label() ?? '',
            'institusi' => e($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => e($peserta->studyProgram?->name ?? '-'),
            'nomor_surat' => e($peserta->suratMasuk?->letter_number ?? '-'),
        ], $extra));

        if (! $rendered) {
            return;
        }

        Mail::to($peserta->email)->queue(new TemplatedApplicationMail($rendered['subject'], $rendered['body']));
    }
}
