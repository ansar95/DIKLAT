<?php

namespace App\Livewire\MasterData\LetterTemplates\Concerns;

use App\Services\Magang\MagangSuratSelesaiRenderer;
use App\Support\Enums\LetterType;
use App\Support\IndonesianDate;

trait HasLetterTemplateEditor
{
    public string $service_id = '';

    public string $letter_type = 'permit';

    public string $name = '';

    public string $body = '';

    public string $version = '1.0';

    public bool $is_active = true;

    public string $previewHtml = '';

    public function refreshPreview(): void
    {
        $lokasi = 'IGD, Rawat Inap';
        $tanggal = IndonesianDate::long(now());

        $sample = [
            'nomor_surat' => 'DIKLAT/SRT/PEN/2026/0001',
            'nomor_pengajuan' => 'DIKLAT/PEN/2026/0001',
            'judul_surat' => 'IZIN PENELITIAN',
            'nama_pemohon' => 'Contoh Nama Pemohon',
            'nim' => 'C04120001',
            'nama_nim' => 'Contoh Nama Pemohon/C04120001',
            'nama_kampus' => 'Universitas Contoh',
            'institusi_pemohon' => 'Universitas Contoh',
            'program_studi' => 'Kedokteran',
            'institusi_prodi' => 'Universitas Contoh/Kedokteran',
            'jurusan' => 'Ilmu Kesehatan',
            'alamat_pemohon' => 'Jl. Contoh No. 1, Makassar',
            'telepon_pemohon' => '081234567890',
            'judul_penelitian' => 'Judul Penelitian Contoh',
            'judul_penelitian_quoted' => '"JUDUL PENELITIAN CONTOH"',
            'judul_kegiatan' => 'Judul Kegiatan Contoh',
            'judul' => 'Judul Pengajuan Contoh',
            'jenis_layanan' => 'Penelitian',
            'jenis_penelitian' => 'Penelitian Observasional',
            'tanggal_mulai' => IndonesianDate::short(now()),
            'tanggal_selesai' => IndonesianDate::short(now()->addMonth()),
            'tanggal_mulai_indonesia' => IndonesianDate::long(now()),
            'tanggal_selesai_indonesia' => IndonesianDate::long(now()->addMonth()),
            'lama_penelitian' => IndonesianDate::long(now()).' s.d. '.IndonesianDate::long(now()->addMonth()),
            'lama_penelitian_range' => IndonesianDate::short(now()).' sampai dengan '.IndonesianDate::short(now()->addMonth()),
            'tanggal_terbit' => IndonesianDate::short(now()),
            'tanggal_surat_indonesia' => $tanggal,
            'unit_tujuan' => $lokasi,
            'lokasi_penelitian' => $lokasi,
            'tabel_dasar' => '<table class="surat-info"><tr>'
                .'<td class="col-label">DASAR</td>'
                .'<td class="col-value">'
                .'<div>1. Surat Permohonan Penelitian.</div>'
                .'<div>2. Surat Rekomendasi Nomor 070/9094/DPMPTSP/2026.</div>'
                .'<div>3. Surat Persetujuan Komite Etik Nomor 1081/KE/2026.</div>'
                .'</td>'
                .'<td class="col-note">Keterangan</td>'
                .'</tr>'
                .'<tr><td class="col-label">Lokasi Penelitian</td><td class="col-value">'.e($lokasi).'</td><td class="col-note"></td></tr>'
                .'<tr><td class="col-label">Tanggal Surat</td><td class="col-value">'.e($tanggal).'</td><td class="col-note"></td></tr>'
                .'</table>',
            'daftar_dasar' => '<div>1. Surat Permohonan Penelitian.</div>',
            'nama_penandatangan' => 'Dr. Contoh Penandatangan',
            'nip_penandatangan' => '197001011990031001',
            'jabatan_penandatangan' => 'Direktur',
            'url_verifikasi' => url('/verifikasi-surat/contoh'),
            'institusi' => (string) config('diklat.institution.name'),
            'unit' => (string) config('diklat.institution.unit'),
            'kota' => (string) config('diklat.institution.city'),
            'jenis_kegiatan' => 'Penelitian',
            'unit_pelaksanaan' => $lokasi,
            'tanggal_mulai_pelaksanaan' => IndonesianDate::long(now()->subMonth()),
            'tanggal_selesai_pelaksanaan' => IndonesianDate::long(now()->subDay()),
            'tanggal_pelaksanaan' => IndonesianDate::long(now()->subMonth()).' s.d. '.IndonesianDate::long(now()->subDay()),
            'jenis_data' => 'Data rekam medis pasien rawat inap',
            'keterangan_pelaksanaan' => 'Kegiatan telah dilaksanakan sesuai izin yang diberikan.',
            'nomor_surat_izin' => 'DIKLAT/SRT/PEN/2026/0001',
            'tanggal_surat_izin' => IndonesianDate::long(now()->subMonths(2)),
            'tanggal_surat_keterangan' => $tanggal,
        ];

        if ($this->letter_type === 'completion') {
            $sample['nomor_surat'] = 'DIKLAT/SKS/PEN/2026/0001';
            $sample['judul_surat'] = 'SURAT KETERANGAN TELAH SELESAI MELAKSANAKAN PENELITIAN';
        }

        if ($this->letter_type === LetterType::MagangCompletion->value) {
            $this->previewHtml = blank($this->body)
                ? ''
                : app(MagangSuratSelesaiRenderer::class)->render($this->body, MagangSuratSelesaiRenderer::sampleVariables());

            return;
        }

        $html = $this->body;

        if (blank($html)) {
            $this->previewHtml = '';

            return;
        }

        if (! str_contains($html, '<')) {
            $html = nl2br(e($html));
            foreach ($sample as $key => $value) {
                $html = str_replace(e('{{'.$key.'}}'), '<strong>'.e((string) $value).'</strong>', $html);
            }
        } else {
            foreach ($sample as $key => $value) {
                $replacement = in_array($key, ['tabel_dasar', 'daftar_dasar'], true)
                    ? (string) $value
                    : e((string) $value);
                $html = str_replace('{{'.$key.'}}', $replacement, $html);
            }
        }

        $this->previewHtml = $html;
    }

    public function updatedLetterType(): void
    {
        $this->refreshPreview();
    }

    public function insertPlaceholder(string $key): void
    {
        $this->dispatch('quill-insert-placeholder', key: $key);
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    protected function placeholders(): array
    {
        if ($this->letter_type === LetterType::MagangCompletion->value) {
            return MagangSuratSelesaiRenderer::placeholders();
        }

        if ($this->letter_type === 'completion') {
            return [
                ['key' => 'judul_surat', 'label' => 'Judul surat keterangan'],
                ['key' => 'nomor_surat', 'label' => 'Nomor surat keterangan'],
                ['key' => 'nama_pemohon', 'label' => 'Nama pemohon'],
                ['key' => 'nim', 'label' => 'NIM'],
                ['key' => 'institusi_pemohon', 'label' => 'Institusi'],
                ['key' => 'program_studi', 'label' => 'Program studi'],
                ['key' => 'jurusan', 'label' => 'Jurusan'],
                ['key' => 'jenis_kegiatan', 'label' => 'Jenis kegiatan'],
                ['key' => 'judul_penelitian_quoted', 'label' => 'Judul (huruf besar + kutip)'],
                ['key' => 'jenis_data', 'label' => 'Jenis data yang diambil'],
                ['key' => 'unit_pelaksanaan', 'label' => 'Unit/Instalasi pelaksanaan'],
                ['key' => 'tanggal_pelaksanaan', 'label' => 'Tanggal pelaksanaan (range)'],
                ['key' => 'nomor_surat_izin', 'label' => 'Nomor surat izin'],
                ['key' => 'tanggal_surat_izin', 'label' => 'Tanggal surat izin'],
                ['key' => 'tanggal_surat_keterangan', 'label' => 'Tanggal surat keterangan'],
                ['key' => 'institusi', 'label' => 'Nama RSUD'],
                ['key' => 'nama_penandatangan', 'label' => 'Nama penandatangan'],
                ['key' => 'nip_penandatangan', 'label' => 'NIP penandatangan'],
                ['key' => 'jabatan_penandatangan', 'label' => 'Jabatan penandatangan'],
            ];
        }

        return [
            ['key' => 'nomor_surat', 'label' => 'Nomor surat'],
            ['key' => 'tabel_dasar', 'label' => 'Tabel DASAR + lokasi + tanggal'],
            ['key' => 'nama_nim', 'label' => 'Nama/NIM'],
            ['key' => 'institusi_prodi', 'label' => 'Institusi/Prodi'],
            ['key' => 'alamat_pemohon', 'label' => 'Alamat'],
            ['key' => 'telepon_pemohon', 'label' => 'Telepon'],
            ['key' => 'judul_penelitian_quoted', 'label' => 'Judul (huruf besar + kutip)'],
            ['key' => 'jenis_penelitian', 'label' => 'Jenis penelitian'],
            ['key' => 'lama_penelitian_range', 'label' => 'Lama penelitian (range)'],
            ['key' => 'lokasi_penelitian', 'label' => 'Lokasi penelitian'],
            ['key' => 'tanggal_surat_indonesia', 'label' => 'Tanggal surat (Indonesia)'],
            ['key' => 'institusi', 'label' => 'Nama RSUD'],
            ['key' => 'nama_penandatangan', 'label' => 'Nama penandatangan'],
            ['key' => 'nip_penandatangan', 'label' => 'NIP penandatangan'],
            ['key' => 'jabatan_penandatangan', 'label' => 'Jabatan penandatangan'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formPayload(): array
    {
        return [
            'service_id' => $this->service_id ?: null,
            'letter_type' => $this->letter_type,
            'name' => $this->name,
            'body' => $this->body,
            'version' => $this->version,
            'is_active' => $this->is_active,
        ];
    }

    protected function defaultBody(): string
    {
        return <<<'HTML'
<p class="judul-surat"><u>IZIN PENELITIAN</u></p>
<p class="nomor-surat">Nomor : {{nomor_surat}}</p>
{{tabel_dasar}}
<p class="mengizinkan">M E N G I Z I N K A N</p>
<table class="surat-kepada">
<tbody>
<tr><td class="k-label">KEPADA</td><td class="k-colon"></td><td class="k-value"></td></tr>
<tr><td class="k-label">NAMA/NIM</td><td class="k-colon">:</td><td class="k-value">{{nama_nim}}</td></tr>
<tr><td class="k-label">INSTITUSI/PRODI</td><td class="k-colon">:</td><td class="k-value">{{institusi_prodi}}</td></tr>
<tr><td class="k-label">ALAMAT</td><td class="k-colon">:</td><td class="k-value">{{alamat_pemohon}}</td></tr>
<tr><td class="k-label">TELP.</td><td class="k-colon">:</td><td class="k-value">{{telepon_pemohon}}</td></tr>
<tr><td class="k-label">UNTUK</td><td class="k-colon">:</td><td class="k-value">MELAKSANAKAN PENELITIAN DI {{institusi}} DENGAN KETERANGAN SEBAGAI BERIKUT;</td></tr>
</tbody>
</table>
<table class="surat-detail">
<tbody>
<tr><td class="d-label">a. Judul</td><td class="d-colon">:</td><td class="d-value">{{judul_penelitian_quoted}}</td></tr>
<tr><td class="d-label">b. Jenis Penelitian</td><td class="d-colon">:</td><td class="d-value">{{jenis_penelitian}}</td></tr>
<tr><td class="d-label">c. Lama Penelitian</td><td class="d-colon">:</td><td class="d-value">{{lama_penelitian_range}}</td></tr>
</tbody>
</table>
<p class="penutup">Izin penelitian ini berlaku selama penelitian berlangsung dan dapat dicabut apabila terbukti melakukan pelanggaran sesuai ketentuan peraturan perundang-undangan.</p>
HTML;
    }

    protected function assertCanManageTemplates(): void
    {
        $user = auth()->user();

        abort_unless(
            $user
            && (
                $user->isSuperAdmin()
                || $user->hasEffectivePermission('master_data.manage')
            ),
            403,
            'Anda tidak memiliki izin untuk mengubah template surat.'
        );
    }
}
