<?php

namespace App\Services\Magang;

use App\Models\Magang\MagangPenempatan;
use App\Models\Magang\MagangPeserta;
use App\Models\Master\Signatory;
use App\Services\Concerns\BaseService;
use App\Support\IndonesianDate;
use Illuminate\Support\Carbon;

/**
 * Isi Surat Keterangan Selesai Magang dari Master Template Surat (jenis magang_completion).
 * Placeholder memakai format {{kunci}}; nilai di-escape, kecuali qr_code (gambar QR yang dibuat sistem).
 */
class MagangSuratSelesaiRenderer extends BaseService
{
    public const RAW_KEYS = ['qr_code'];

    /**
     * @return list<array{key: string, label: string}>
     */
    public static function placeholders(): array
    {
        return [
            ['key' => 'nomor_surat', 'label' => 'Nomor surat'],
            ['key' => 'tanggal_surat', 'label' => 'Tanggal surat'],
            ['key' => 'nama_pemohon', 'label' => 'Nama peserta'],
            ['key' => 'nim', 'label' => 'NIM'],
            ['key' => 'tempat_lahir', 'label' => 'Tempat lahir'],
            ['key' => 'tanggal_lahir', 'label' => 'Tanggal lahir'],
            ['key' => 'jenis_kelamin', 'label' => 'Jenis kelamin'],
            ['key' => 'nama_institusi', 'label' => 'Institusi'],
            ['key' => 'program_studi', 'label' => 'Program studi'],
            ['key' => 'jurusan', 'label' => 'Jurusan'],
            ['key' => 'jenjang', 'label' => 'Jenjang'],
            ['key' => 'nomor_registrasi', 'label' => 'Nomor registrasi'],
            ['key' => 'tanggal_mulai_magang', 'label' => 'Tanggal mulai magang'],
            ['key' => 'tanggal_selesai_magang', 'label' => 'Tanggal selesai magang'],
            ['key' => 'total_durasi_magang', 'label' => 'Total durasi magang'],
            ['key' => 'nilai_akhir', 'label' => 'Nilai akhir'],
            ['key' => 'predikat', 'label' => 'Predikat'],
            ['key' => 'nama_penandatangan', 'label' => 'Nama penandatangan'],
            ['key' => 'nip_penandatangan', 'label' => 'NIP penandatangan'],
            ['key' => 'jabatan_penandatangan', 'label' => 'Jabatan penandatangan'],
            ['key' => 'qr_code', 'label' => 'QR Code verifikasi'],
        ];
    }

    /**
     * Data contoh untuk preview di Master Template Surat.
     *
     * @return array<string, string>
     */
    public static function sampleVariables(): array
    {
        return [
            'nomor_surat' => 'SKSM/RSUD-DAYA/001/'.now()->year,
            'tanggal_surat' => IndonesianDate::long(now()),
            'nama_pemohon' => 'Contoh Nama Peserta',
            'nim' => 'C04120001',
            'tempat_lahir' => 'Makassar',
            'tanggal_lahir' => '1 Januari 2003',
            'jenis_kelamin' => 'Perempuan',
            'nama_institusi' => 'Universitas Contoh',
            'program_studi' => 'Keperawatan',
            'jurusan' => 'Ilmu Keperawatan',
            'jenjang' => 'D3',
            'nomor_registrasi' => 'MAG-'.now()->year.'-000001',
            'tanggal_mulai_magang' => IndonesianDate::long(now()->subMonths(2)),
            'tanggal_selesai_magang' => IndonesianDate::long(now()->subDay()),
            'total_durasi_magang' => '60 hari',
            'nilai_akhir' => '85',
            'predikat' => 'A',
            'nama_penandatangan' => 'Dr. Contoh Penandatangan',
            'nip_penandatangan' => '197001011990031001',
            'jabatan_penandatangan' => 'Direktur',
            'qr_code' => '<span style="display:inline-block;width:70px;height:70px;border:1px dashed #9CA3AF;text-align:center;line-height:70px;font-size:10px;color:#6B7280;">QR</span>',
        ];
    }

    /**
     * Periode magang dari seluruh periode penempatan valid. Durasi dihitung dari hari yang benar-benar
     * tercakup periode (periode tumpang tindih tidak dihitung ganda; jeda antar periode tidak dihitung).
     *
     * @return array{start: ?Carbon, end: ?Carbon, days: int, gap_days: int}
     */
    public function period(MagangPeserta $peserta): array
    {
        $ranges = $peserta->penempatan
            ->reject(fn (MagangPenempatan $item) => $item->isCancelled())
            ->map(fn (MagangPenempatan $item) => [$item->start_date->copy()->startOfDay(), $item->end_date->copy()->startOfDay()])
            ->sortBy(fn (array $range) => $range[0]->timestamp)
            ->values();

        if ($ranges->isEmpty()) {
            if (! $peserta->hasInternshipPeriod()) {
                return ['start' => null, 'end' => null, 'days' => 0, 'gap_days' => 0];
            }

            $start = $peserta->internship_start_date->copy()->startOfDay();
            $end = $peserta->internship_end_date->copy()->startOfDay();

            return ['start' => $start, 'end' => $end, 'days' => (int) $start->diffInDays($end) + 1, 'gap_days' => 0];
        }

        $days = 0;
        $gaps = 0;
        $cursorEnd = null;

        foreach ($ranges as [$start, $end]) {
            if ($cursorEnd === null || $start->gt($cursorEnd)) {
                if ($cursorEnd !== null) {
                    $gaps += max(0, (int) $cursorEnd->diffInDays($start) - 1);
                }
                $days += (int) $start->diffInDays($end) + 1;
                $cursorEnd = $end->copy();
            } elseif ($end->gt($cursorEnd)) {
                $days += (int) $cursorEnd->diffInDays($end);
                $cursorEnd = $end->copy();
            }
        }

        return [
            'start' => $ranges->min(fn (array $range) => $range[0]),
            'end' => $cursorEnd,
            'days' => $days,
            'gap_days' => $gaps,
        ];
    }

    /**
     * @param  array{name: ?string, nip: ?string, position: ?string}  $signatory
     * @return array<string, string>
     */
    public function variables(MagangPeserta $peserta, array $signatory, ?string $nomorSurat, Carbon $tanggalSurat): array
    {
        $peserta->loadMissing(['suratMasuk.campus', 'studyProgram', 'major', 'educationLevel', 'penempatan', 'penilaianAkhir']);
        $period = $this->period($peserta);
        $penilaian = $peserta->penilaianAkhir;

        return [
            'nomor_surat' => $nomorSurat ?? '[Nomor surat dibuat saat diterbitkan]',
            'tanggal_surat' => IndonesianDate::long($tanggalSurat),
            'nama_pemohon' => (string) $peserta->full_name,
            'nim' => (string) ($peserta->nim ?: '-'),
            'tempat_lahir' => (string) ($peserta->birth_place ?: '-'),
            'tanggal_lahir' => IndonesianDate::long($peserta->birth_date),
            'jenis_kelamin' => $peserta->gender?->label() ?? '-',
            'nama_institusi' => (string) ($peserta->suratMasuk?->campus?->name ?? '-'),
            'program_studi' => (string) ($peserta->studyProgram?->name ?? '-'),
            'jurusan' => (string) ($peserta->major?->name ?? '-'),
            'jenjang' => (string) ($peserta->educationLevel?->name ?? '-'),
            'nomor_registrasi' => (string) ($peserta->registration_number ?? '-'),
            'tanggal_mulai_magang' => IndonesianDate::long($period['start']),
            'tanggal_selesai_magang' => IndonesianDate::long($period['end']),
            'total_durasi_magang' => $period['days'] > 0 ? $period['days'].' hari' : '-',
            'nilai_akhir' => $penilaian?->final_score !== null ? $penilaian->scoreLabel() : '-',
            'predikat' => (string) ($penilaian?->predikat_name ?: ($penilaian?->predikat_code ?: '-')),
            'nama_penandatangan' => (string) ($signatory['name'] ?? '-'),
            'nip_penandatangan' => (string) ($signatory['nip'] ?? '-'),
            'jabatan_penandatangan' => (string) ($signatory['position'] ?? '-'),
        ];
    }

    /**
     * @return array{id: string, name: ?string, nip: ?string, position: ?string, signature_path: ?string, stamp_path: ?string}
     */
    public function signatorySnapshot(Signatory $signatory): array
    {
        return [
            'id' => $signatory->id,
            'name' => $signatory->name,
            'nip' => $signatory->nip,
            'position' => $signatory->position,
            'signature_path' => $signatory->signature_path,
            'stamp_path' => $signatory->stamp_path,
        ];
    }

    /**
     * @param  array<string, string>  $variables
     */
    public function render(string $templateBody, array $variables, ?string $qrDataUri = null): string
    {
        if ($qrDataUri !== null || ! array_key_exists('qr_code', $variables)) {
            $variables['qr_code'] = $qrDataUri
                ? '<img src="'.$qrDataUri.'" alt="QR Code verifikasi" style="width:80px;height:80px;">'
                : '';
        }

        return (string) preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function (array $match) use ($variables) {
            $key = strtolower($match[1]);

            if (! array_key_exists($key, $variables)) {
                return $match[0];
            }

            return in_array($key, self::RAW_KEYS, true) ? $variables[$key] : e($variables[$key]);
        }, $this->sanitize($templateBody));
    }

    public function usesQrPlaceholder(string $templateBody): bool
    {
        return (bool) preg_match('/\{\{\s*qr_code\s*\}\}/i', $templateBody);
    }

    /**
     * Buang elemen/atribut berbahaya dari HTML template sebelum dirender ke PDF/preview.
     */
    public function sanitize(string $html): string
    {
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|form|input|button|link|meta)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|form|input|button|link|meta)\b[^>]*/?>#is', '', $html);
        $html = (string) preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);

        return (string) preg_replace('#(href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data):[^"\']*\2#i', '$1="#"', $html);
    }
}
