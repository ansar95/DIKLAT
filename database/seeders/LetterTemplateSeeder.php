<?php

namespace Database\Seeders;

use App\Models\Master\LetterTemplate;
use App\Models\Master\Service;
use Illuminate\Database\Seeder;

class LetterTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $researchBody = <<<'HTML'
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

        $dataCollectionBody = <<<'HTML'
<p class="judul-surat"><u>IZIN PENGAMBILAN DATA</u></p>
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
<tr><td class="k-label">UNTUK</td><td class="k-colon">:</td><td class="k-value">MELAKSANAKAN PENGAMBILAN DATA AWAL DI {{institusi}} DENGAN KETERANGAN SEBAGAI BERIKUT;</td></tr>
</tbody>
</table>

<table class="surat-detail">
<tbody>
<tr><td class="d-label">a. Judul</td><td class="d-colon">:</td><td class="d-value">{{judul_penelitian_quoted}}</td></tr>
<tr><td class="d-label">b. Tujuan Pengambilan Data</td><td class="d-colon">:</td><td class="d-value">{{jenis_pengambilan_data}}</td></tr>
<tr><td class="d-label">c. Lama Pengambilan Data</td><td class="d-colon">:</td><td class="d-value">{{lama_penelitian_range}}</td></tr>
</tbody>
</table>

<p class="penutup">Izin pengambilan data ini berlaku selama pengambilan data berlangsung dan dapat dicabut apabila terbukti melakukan pelanggaran sesuai ketentuan perundang-undangan.</p>
HTML;

        $research = Service::query()->where('code', 'PEN')->first();
        $dataCollection = Service::query()->where('code', 'PDG')->first()
            ?? Service::query()->where('code', 'PD')->first()
            ?? Service::query()->where('code', 'DATA')->first();

        if ($research) {
            LetterTemplate::query()->updateOrCreate(
                [
                    'service_id' => $research->id,
                    'name' => 'Surat Izin Penelitian',
                ],
                [
                    'body' => $researchBody,
                    'version' => '2.1',
                    'is_active' => true,
                ],
            );
        }

        if ($dataCollection) {
            LetterTemplate::query()->updateOrCreate(
                [
                    'service_id' => $dataCollection->id,
                    'name' => 'Surat Izin Pengambilan Data',
                ],
                [
                    'body' => $dataCollectionBody,
                    'version' => '2.2',
                    'is_active' => true,
                ],
            );
        }

        LetterTemplate::query()->updateOrCreate(
            [
                'service_id' => null,
                'name' => 'Surat Izin Umum',
            ],
            [
                'body' => $researchBody,
                'version' => '2.2',
                'is_active' => true,
            ],
        );
    }
}
