<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Magang\MagangSuratSelesai;
use App\Services\Concerns\BaseService;
use App\Support\Enums\MagangPemantauanStatus;
use App\Support\Enums\MagangPenempatanStatus;
use App\Support\Enums\MagangPenilaianAkhirStatus;
use App\Support\Enums\MagangPesertaOrientasiStatus;
use App\Support\Enums\MagangPesertaStatus;
use App\Support\Enums\MagangSeminarStatus;
use App\Support\Enums\MagangSuratSelesaiStatus;
use App\Support\Enums\MagangTagihanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Syarat penerbitan Surat Keterangan Selesai Magang: seluruh tahap magang tuntas, Penilaian Akhir selesai,
 * dan seminar (opsional) berstatus Tidak Mengikuti atau Selesai.
 */
class MagangCompletionEligibilityService extends BaseService
{
    public const RELATIONS = [
        'tagihanAktif',
        'penempatan.lembarPemantauan',
        'penilaianAkhir',
        'seminarAktif',
    ];

    /**
     * @return array{eligible: bool, checks: list<array{key: string, label: string, status: string, message: string}>, reason: ?string}
     */
    public function canIssueCertificate(MagangPeserta $peserta): array
    {
        $peserta->loadMissing(self::RELATIONS);

        $prefix = 'Surat belum dapat diterbitkan karena ';
        $checks = [];

        $add = function (string $key, string $label, bool $passed, string $passedMessage, string $failedMessage) use (&$checks, $prefix): void {
            $checks[] = [
                'key' => $key,
                'label' => $label,
                'status' => $passed ? 'passed' : 'failed',
                'message' => $passed ? $passedMessage : $prefix.$failedMessage,
            ];
        };

        $add('verification', 'Verifikasi pendaftaran', $peserta->status === MagangPesertaStatus::Verified,
            'Pendaftaran peserta telah lolos verifikasi.',
            'pendaftaran peserta belum lolos verifikasi.');

        $add('payment', 'Pembayaran lunas', $peserta->tagihanAktif?->status === MagangTagihanStatus::Paid,
            'Tagihan magang telah lunas.',
            'pembayaran magang belum lunas.');

        $add('orientation', 'Orientasi selesai', $peserta->isOrientationCompleted(),
            'Peserta telah menyelesaikan orientasi.',
            'orientasi magang peserta belum diselesaikan.');

        $valid = $peserta->penempatan->reject(fn (MagangPenempatan $item) => $item->isCancelled());
        $statuses = $valid->map(fn (MagangPenempatan $item) => $item->effectiveStatus());

        $add('placement', 'Penempatan selesai', $valid->isNotEmpty() && $statuses->every(fn ($status) => $status === MagangPenempatanStatus::Completed),
            'Seluruh periode penempatan ('.$valid->count().' periode) telah berakhir.',
            match (true) {
                $valid->isEmpty() => 'peserta belum memiliki periode penempatan.',
                $statuses->contains(MagangPenempatanStatus::Active) => 'peserta masih memiliki periode penempatan yang aktif.',
                default => 'peserta masih memiliki periode penempatan yang belum dimulai.',
            });

        $add('monitoring', 'Monitoring selesai', $valid->isNotEmpty() && $valid->every(fn (MagangPenempatan $item) => $item->lembarPemantauan?->isCompleted() === true),
            'Lembar pemantauan seluruh periode telah diselesaikan.',
            'lembar pemantauan (monitoring) belum diselesaikan pada seluruh periode penempatan.');

        $add('assessment', 'Penilaian akhir selesai', $peserta->hasCompletedFinalAssessment(),
            'Penilaian Akhir Magang telah difinalisasi.',
            'Penilaian Akhir Magang belum diselesaikan.');

        $seminar = $peserta->seminarAktif;

        $add('seminar', 'Seminar tidak diikuti / selesai', $seminar !== null && $seminar->status->isFinishedForCompletion(),
            $seminar?->status === MagangSeminarStatus::NotParticipating ? 'Peserta memilih tidak mengikuti seminar.' : 'Seminar peserta telah selesai.',
            $seminar === null
                ? 'peserta belum menentukan pilihan seminar.'
                : 'seminar peserta masih berstatus "'.$seminar->status->label().'".');

        $failed = collect($checks)->firstWhere('status', 'failed');

        return [
            'eligible' => $failed === null,
            'checks' => $checks,
            'reason' => $failed['message'] ?? null,
        ];
    }

    /**
     * Batasi query peserta pada yang memenuhi seluruh syarat penerbitan (setara canIssueCertificate).
     */
    public function scopeEligible(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query
            ->where('magang_peserta.status', MagangPesertaStatus::Verified->value)
            ->where('magang_peserta.orientation_status', MagangPesertaOrientasiStatus::Completed->value)
            ->whereHas('tagihanAktif', fn (Builder $tagihan) => $tagihan->where('magang_tagihan.status', MagangTagihanStatus::Paid->value))
            ->whereHas('penempatan', fn (Builder $p) => $p->valid())
            ->whereDoesntHave('penempatan', fn (Builder $p) => $p->valid()->where(fn (Builder $blocking) => $blocking
                ->whereDate('magang_penempatan.end_date', '>=', $today)
                ->orWhereDoesntHave('lembarPemantauan', fn (Builder $lembar) => $lembar->where('status', MagangPemantauanStatus::Completed->value))))
            ->whereHas('penilaianAkhir', fn (Builder $p) => $p->where('status', MagangPenilaianAkhirStatus::Completed->value))
            ->whereHas('seminarAktif', fn (Builder $s) => $s->whereIn('magang_seminar_pengajuan.status', [
                MagangSeminarStatus::NotParticipating->value,
                MagangSeminarStatus::Completed->value,
            ]));
    }

    public function scopeNotEligible(Builder $query): Builder
    {
        return $query->whereNotIn('magang_peserta.id', $this->scopeEligible(MagangPeserta::query())->select('magang_peserta.id'));
    }

    /**
     * Status gabungan untuk daftar: BELUM MEMENUHI SYARAT / SIAP DITERBITKAN / SUDAH TERBIT / DIBATALKAN.
     *
     * @return array{key: string, label: string, color: string}
     */
    public function displayStatus(bool $eligible, ?MagangSuratSelesai $active, ?MagangSuratSelesai $latest): array
    {
        return match (true) {
            $active?->status === MagangSuratSelesaiStatus::Issued => ['key' => 'issued', 'label' => 'SUDAH TERBIT', 'color' => 'success'],
            $active === null && $latest?->isCancelled() === true => ['key' => 'cancelled', 'label' => 'DIBATALKAN', 'color' => 'danger'],
            $eligible => ['key' => 'ready', 'label' => 'SIAP DITERBITKAN', 'color' => 'info'],
            default => ['key' => 'not_eligible', 'label' => 'BELUM MEMENUHI SYARAT', 'color' => 'warning'],
        };
    }
}
