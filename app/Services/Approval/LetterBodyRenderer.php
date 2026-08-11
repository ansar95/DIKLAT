<?php

namespace App\Services\Approval;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Master\LetterTemplate;
use App\Models\Master\ResearchType;
use App\Models\Master\Signatory;
use App\Services\Concerns\BaseService;
use App\Support\Enums\CollectionType;
use App\Support\IndonesianDate;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LetterBodyRenderer extends BaseService
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function render(
        LetterTemplate $template,
        Application $application,
        Signatory $signatory,
        string $letterNumber,
        string $verificationUrl,
        array $extra = [],
        CarbonInterface|string|null $issuedAt = null,
    ): string {
        $application->loadMissing([
            'applicant.campus',
            'applicant.studyProgram',
            'applicant.major',
            'service',
            'hospitalUnits',
            'documents.requirement',
        ]);

        $applicant = $application->applicant;
        $issuedAt = $issuedAt
            ? ($issuedAt instanceof CarbonInterface ? Carbon::instance($issuedAt) : Carbon::parse($issuedAt))
            : now();
        $lokasi = $application->hospitalUnits->pluck('name')->filter()->implode(', ') ?: '-';
        $jenisPenelitian = $this->resolveResearchTypeName($application);
        $institusiPemohon = $applicant?->campus?->name ?? '-';
        $programStudi = $applicant?->studyProgram?->name ?? '-';
        $nama = $applicant?->full_name ?? '-';
        $nim = filled($applicant?->nim) ? $applicant->nim : '-';
        $judul = (string) ($application->title ?? '-');

        $variables = array_merge([
            'nomor_surat' => $letterNumber,
            'nomor_pengajuan' => $application->displayNumber(),
            'judul_surat' => 'IZIN PENELITIAN',
            'nama_pemohon' => $nama,
            'nim' => $nim,
            'nama_nim' => $nama.'/'.$nim,
            'nama_kampus' => $institusiPemohon,
            'institusi_pemohon' => $institusiPemohon,
            'program_studi' => $programStudi,
            'institusi_prodi' => $institusiPemohon.'/'.$programStudi,
            'jurusan' => $applicant?->major?->name ?? '-',
            'alamat_pemohon' => $applicant?->domicile_address
                ?: ($applicant?->identity_address ?? '-'),
            'telepon_pemohon' => filled($applicant?->phone) ? $applicant->phone : '-',
            'judul_penelitian' => $judul,
            'judul_penelitian_quoted' => '"'.mb_strtoupper($judul).'"',
            'judul_kegiatan' => $judul,
            'judul' => $judul,
            'jenis_layanan' => $application->service?->name ?? '-',
            'jenis_penelitian' => $jenisPenelitian,
            'jenis_pengambilan_data' => CollectionType::labelFor(
                data_get($application->form_data, 'collection_type'),
                data_get($application->form_data, 'collection_type_other'),
            ),
            'tanggal_mulai' => IndonesianDate::short($application->start_date),
            'tanggal_selesai' => IndonesianDate::short($application->end_date),
            'tanggal_mulai_indonesia' => IndonesianDate::long($application->start_date),
            'tanggal_selesai_indonesia' => IndonesianDate::long($application->end_date),
            'lama_penelitian' => $this->formatResearchDuration($application),
            'lama_penelitian_range' => $this->formatResearchDurationRange($application),
            'tanggal_terbit' => IndonesianDate::short($issuedAt),
            'tanggal_surat_indonesia' => IndonesianDate::long($issuedAt),
            'unit_tujuan' => $lokasi,
            'lokasi_penelitian' => $lokasi,
            'lokasi_pengambilan_data' => $lokasi,
            'tabel_dasar' => $this->buildInfoTableHtml(
                $application->documents,
                $lokasi,
                IndonesianDate::long($issuedAt),
                $application->isDataCollection()
                    ? 'Lokasi Pengambilan Data'
                    : 'Lokasi Penelitian',
            ),
            'daftar_dasar' => $this->buildDasarListHtml($application->documents),
            'nama_penandatangan' => $signatory->name,
            'nip_penandatangan' => $signatory->nip ?? '',
            'jabatan_penandatangan' => $signatory->position ?? '',
            'url_verifikasi' => $verificationUrl,
            'institusi' => (string) config('diklat.institution.name'),
            'unit' => (string) config('diklat.institution.unit'),
            'kota' => (string) config('diklat.institution.city'),
        ], $extra);

        $body = $template->body;
        foreach ($variables as $key => $value) {
            $replacement = in_array($key, ['tabel_dasar', 'daftar_dasar'], true)
                ? (string) $value
                : e((string) $value);

            $body = str_replace('{{'.$key.'}}', $replacement, $body);
        }

        return $body;
    }

    protected function resolveResearchTypeName(Application $application): string
    {
        $researchTypeId = data_get($application->form_data, 'research_type_id');

        if (blank($researchTypeId)) {
            return '-';
        }

        return ResearchType::query()->whereKey($researchTypeId)->value('name') ?: '-';
    }

    protected function formatResearchDuration(Application $application): string
    {
        $start = IndonesianDate::long($application->start_date);
        $end = IndonesianDate::long($application->end_date);

        if ($start === '-' && $end === '-') {
            return '-';
        }

        return $start.' s.d. '.$end;
    }

    protected function formatResearchDurationRange(Application $application): string
    {
        $start = IndonesianDate::short($application->start_date);
        $end = IndonesianDate::short($application->end_date);

        if ($start === '-' && $end === '-') {
            return '-';
        }

        return $start.' sampai dengan '.$end;
    }

    /**
     * Tabel 3 kolom seperti format resmi: DASAR | daftar | Keterangan, plus lokasi & tanggal.
     *
     * @param  Collection<int, ApplicationDocument>  $documents
     */
    protected function buildInfoTableHtml(
        Collection $documents,
        string $lokasi,
        string $tanggalSurat,
        string $lokasiLabel = 'Lokasi Penelitian',
    ): string {
        return '<table class="surat-info">'
            .'<tr>'
            .'<td class="col-label">DASAR</td>'
            .'<td class="col-value">'.$this->buildDasarListHtml($documents).'</td>'
            .'<td class="col-note">Keterangan</td>'
            .'</tr>'
            .'<tr>'
            .'<td class="col-label">'.e($lokasiLabel).'</td>'
            .'<td class="col-value">'.e($lokasi).'</td>'
            .'<td class="col-note"></td>'
            .'</tr>'
            .'<tr>'
            .'<td class="col-label">Tanggal Surat</td>'
            .'<td class="col-value">'.e($tanggalSurat).'</td>'
            .'<td class="col-note"></td>'
            .'</tr>'
            .'</table>';
    }

    /**
     * @param  Collection<int, ApplicationDocument>  $documents
     */
    protected function buildDasarListHtml(Collection $documents): string
    {
        $rows = $documents
            ->filter(fn (ApplicationDocument $document) => filled($document->file_path))
            ->filter(fn (ApplicationDocument $document) => ! $this->isPaymentDocument($document))
            ->sortBy(fn (ApplicationDocument $document) => $document->requirement?->sort_order ?? 999)
            ->values();

        if ($rows->isEmpty()) {
            return '<div>-</div>';
        }

        $html = '';
        foreach ($rows as $index => $document) {
            $dasar = $document->requirement?->name
                ?: ($document->original_name ?: 'Dokumen');

            $line = ($index + 1).'. '.$dasar;
            if (filled($document->document_number)) {
                $line .= ' Nomor '.$document->document_number;
            }
            $line .= '.';

            $html .= '<div>'.e($line).'</div>';
        }

        return $html;
    }

    protected function isPaymentDocument(ApplicationDocument $document): bool
    {
        $haystack = strtolower(trim(
            ($document->requirement?->code ?? '').' '.($document->requirement?->name ?? '')
        ));

        foreach (['bukti setor', 'bukti bayar', 'pembayaran', 'payment', 'invoice', 'setor'] as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
