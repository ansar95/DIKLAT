<?php

namespace Database\Seeders;

use App\Models\Master\EmailTemplate;
use App\Models\Master\LetterTemplate;
use App\Models\Master\Service;
use App\Models\Master\ServiceRequirement;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Enums\LetterType;
use App\Support\Enums\RequirementCategory;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: aman dijalankan ulang pada database yang sudah berjalan.
 */
class ActivityCompletionSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $this->seedPostActivityRequirements();
        $this->seedLetterTemplates();
        $this->seedEmailTemplates();
    }

    protected function seedPermissions(): void
    {
        $definitions = config('permissions.definitions.completion', []);
        $baseOrder = (int) Permission::query()->max('sort_order');

        foreach ($definitions as $index => $item) {
            Permission::query()->updateOrCreate(
                ['name' => $item['name'], 'guard_name' => 'web'],
                [
                    'module' => 'completion',
                    'label' => $item['label'] ?? $item['name'],
                    'description' => $item['description'] ?? null,
                    'sort_order' => Permission::query()->where('name', $item['name'])->value('sort_order') ?? ($baseOrder + $index + 1),
                ],
            );
        }

        $roleMap = [
            'Super Admin' => ['completion.view', 'completion.verify', 'completion.approve', 'completion.reject', 'completion.submit'],
            'Admin Diklat' => ['completion.view', 'completion.verify', 'completion.approve', 'completion.reject'],
            'Verifikator Berkas' => ['completion.view', 'completion.verify'],
            'Pejabat Penandatangan' => ['completion.view', 'completion.approve', 'completion.reject'],
            'Direktur' => ['completion.view'],
            'Pemohon' => ['completion.submit'],
        ];

        foreach ($roleMap as $roleName => $permissionNames) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();

            if ($role) {
                $role->givePermissionTo($permissionNames);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function seedPostActivityRequirements(): void
    {
        $research = Service::query()->where('code', 'PEN')->first();
        $dataCollection = Service::query()->whereIn('code', ['DATA', 'PDG', 'PD'])->orderBy('sort_order')->first();

        $sets = [];

        if ($research) {
            $sets[] = [$research, [
                [
                    'code' => 'PASCA_LAPORAN_PENELITIAN',
                    'name' => 'Laporan Hasil Penelitian',
                    'is_required' => true,
                    'allowed_mimes' => 'pdf',
                    'notes' => 'Laporan akhir / hasil penelitian (skripsi, tesis, atau laporan) yang telah disusun.',
                    'sort_order' => 101,
                ],
                [
                    'code' => 'PASCA_BUKTI_PENYELESAIAN',
                    'name' => 'Bukti Penyelesaian dari Unit/Instalasi',
                    'is_required' => true,
                    'allowed_mimes' => 'pdf,jpg,jpeg,png',
                    'notes' => 'Lembar keterangan/absensi yang ditandatangani kepala unit/instalasi tempat penelitian.',
                    'sort_order' => 102,
                ],
                [
                    'code' => 'PASCA_DOKUMEN_PENDUKUNG',
                    'name' => 'Dokumen Pendukung Pasca Kegiatan',
                    'is_required' => false,
                    'allowed_mimes' => 'pdf,jpg,jpeg,png,doc,docx',
                    'notes' => 'Dokumentasi atau dokumen pendukung lainnya (opsional).',
                    'sort_order' => 103,
                ],
            ]];
        }

        if ($dataCollection) {
            $sets[] = [$dataCollection, [
                [
                    'code' => 'PASCA_LAPORAN_PENGAMBILAN_DATA',
                    'name' => 'Laporan Pengambilan Data',
                    'is_required' => true,
                    'allowed_mimes' => 'pdf',
                    'notes' => 'Ringkasan data yang telah diambil beserta periode dan sumber data.',
                    'sort_order' => 101,
                ],
                [
                    'code' => 'PASCA_BUKTI_PENYELESAIAN',
                    'name' => 'Bukti Penyelesaian dari Unit/Instalasi',
                    'is_required' => true,
                    'allowed_mimes' => 'pdf,jpg,jpeg,png',
                    'notes' => 'Lembar keterangan yang ditandatangani kepala unit/instalasi tempat pengambilan data.',
                    'sort_order' => 102,
                ],
                [
                    'code' => 'PASCA_DOKUMEN_PENDUKUNG',
                    'name' => 'Dokumen Pendukung Pasca Kegiatan',
                    'is_required' => false,
                    'allowed_mimes' => 'pdf,jpg,jpeg,png,doc,docx',
                    'notes' => 'Dokumentasi atau dokumen pendukung lainnya (opsional).',
                    'sort_order' => 103,
                ],
            ]];
        }

        foreach ($sets as [$service, $requirements]) {
            foreach ($requirements as $requirement) {
                $existing = ServiceRequirement::query()
                    ->withTrashed()
                    ->where('service_id', $service->id)
                    ->where('code', $requirement['code'])
                    ->first();

                if ($existing) {
                    // Jangan menimpa pengaturan yang sudah diubah admin di Master Persyaratan.
                    if ($existing->category !== RequirementCategory::PostActivity) {
                        $existing->update(['category' => RequirementCategory::PostActivity->value]);
                    }

                    continue;
                }

                ServiceRequirement::query()->create([
                    'service_id' => $service->id,
                    'code' => $requirement['code'],
                    'name' => $requirement['name'],
                    'category' => RequirementCategory::PostActivity->value,
                    'is_required' => $requirement['is_required'],
                    'allowed_mimes' => $requirement['allowed_mimes'],
                    'max_size_kb' => 10240,
                    'notes' => $requirement['notes'],
                    'is_active' => true,
                    'sort_order' => $requirement['sort_order'],
                ]);
            }
        }
    }

    protected function seedLetterTemplates(): void
    {
        $research = Service::query()->where('code', 'PEN')->first();
        $dataCollection = Service::query()->whereIn('code', ['DATA', 'PDG', 'PD'])->orderBy('sort_order')->first();

        if ($research) {
            $this->upsertLetterTemplate($research->id, 'Surat Keterangan Selesai Penelitian', $this->researchBody());
        }

        if ($dataCollection) {
            $this->upsertLetterTemplate($dataCollection->id, 'Surat Keterangan Selesai Pengambilan Data', $this->dataCollectionBody());
        }

        $this->upsertLetterTemplate(null, 'Surat Keterangan Selesai Umum', $this->genericBody());
    }

    protected function upsertLetterTemplate(?string $serviceId, string $name, string $body): void
    {
        $exists = LetterTemplate::query()
            ->withTrashed()
            ->where('service_id', $serviceId)
            ->where('name', $name)
            ->exists();

        if ($exists) {
            return;
        }

        LetterTemplate::query()->create([
            'service_id' => $serviceId,
            'letter_type' => LetterType::Completion->value,
            'name' => $name,
            'body' => $body,
            'version' => '1.0',
            'is_active' => true,
        ]);
    }

    protected function researchBody(): string
    {
        return <<<'HTML'
<p class="judul-surat"><u>{{judul_surat}}</u></p>
<p class="nomor-surat">Nomor : {{nomor_surat}}</p>

<p class="paragraf">Yang bertanda tangan di bawah ini menerangkan bahwa:</p>

<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Nama/NIM</td><td class="d-colon">:</td><td class="d-value">{{nama_nim}}</td></tr>
<tr><td class="d-label">Institusi/Program Studi</td><td class="d-colon">:</td><td class="d-value">{{institusi_prodi}}</td></tr>
</tbody>
</table>

<p class="paragraf">telah selesai melaksanakan penelitian di {{institusi}} berdasarkan Surat Izin Penelitian Nomor {{nomor_surat_izin}} tanggal {{tanggal_surat_izin}}, dengan keterangan sebagai berikut:</p>

<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Judul Penelitian</td><td class="d-colon">:</td><td class="d-value">{{judul_penelitian_quoted}}</td></tr>
<tr><td class="d-label">Unit/Instalasi</td><td class="d-colon">:</td><td class="d-value">{{unit_pelaksanaan}}</td></tr>
<tr><td class="d-label">Waktu Pelaksanaan</td><td class="d-colon">:</td><td class="d-value">{{tanggal_pelaksanaan}}</td></tr>
</tbody>
</table>

<p class="penutup">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
HTML;
    }

    protected function dataCollectionBody(): string
    {
        return <<<'HTML'
<p class="judul-surat"><u>{{judul_surat}}</u></p>
<p class="nomor-surat">Nomor : {{nomor_surat}}</p>

<p class="paragraf">Yang bertanda tangan di bawah ini menerangkan bahwa:</p>

<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Nama/NIM</td><td class="d-colon">:</td><td class="d-value">{{nama_nim}}</td></tr>
<tr><td class="d-label">Institusi/Program Studi</td><td class="d-colon">:</td><td class="d-value">{{institusi_prodi}}</td></tr>
</tbody>
</table>

<p class="paragraf">telah selesai melaksanakan pengambilan data di {{institusi}} berdasarkan Surat Izin Pengambilan Data Nomor {{nomor_surat_izin}} tanggal {{tanggal_surat_izin}}, dengan keterangan sebagai berikut:</p>

<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Judul</td><td class="d-colon">:</td><td class="d-value">{{judul_penelitian_quoted}}</td></tr>
<tr><td class="d-label">Jenis Data yang Diambil</td><td class="d-colon">:</td><td class="d-value">{{jenis_data}}</td></tr>
<tr><td class="d-label">Unit/Instalasi</td><td class="d-colon">:</td><td class="d-value">{{unit_pelaksanaan}}</td></tr>
<tr><td class="d-label">Waktu Pengambilan Data</td><td class="d-colon">:</td><td class="d-value">{{tanggal_pelaksanaan}}</td></tr>
</tbody>
</table>

<p class="penutup">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
HTML;
    }

    protected function genericBody(): string
    {
        return <<<'HTML'
<p class="judul-surat"><u>{{judul_surat}}</u></p>
<p class="nomor-surat">Nomor : {{nomor_surat}}</p>

<p class="paragraf">Yang bertanda tangan di bawah ini menerangkan bahwa:</p>

<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Nama/NIM</td><td class="d-colon">:</td><td class="d-value">{{nama_nim}}</td></tr>
<tr><td class="d-label">Institusi/Program Studi</td><td class="d-colon">:</td><td class="d-value">{{institusi_prodi}}</td></tr>
</tbody>
</table>

<p class="paragraf">telah selesai melaksanakan kegiatan {{jenis_kegiatan}} di {{institusi}} berdasarkan surat izin Nomor {{nomor_surat_izin}} tanggal {{tanggal_surat_izin}}, dengan keterangan sebagai berikut:</p>

<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Judul</td><td class="d-colon">:</td><td class="d-value">{{judul_penelitian_quoted}}</td></tr>
<tr><td class="d-label">Unit/Instalasi</td><td class="d-colon">:</td><td class="d-value">{{unit_pelaksanaan}}</td></tr>
<tr><td class="d-label">Waktu Pelaksanaan</td><td class="d-colon">:</td><td class="d-value">{{tanggal_pelaksanaan}}</td></tr>
</tbody>
</table>

<p class="penutup">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
HTML;
    }

    protected function seedEmailTemplates(): void
    {
        $templates = [
            'COMPLETION_SUBMITTED' => [
                'name' => 'Konfirmasi Selesai Kegiatan Diterima',
                'subject' => 'Konfirmasi Selesai Kegiatan {{nomor_pengajuan}} Diterima',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Konfirmasi selesai kegiatan <strong>{{jenis_kegiatan}}</strong> untuk permohonan <strong>{{nomor_pengajuan}}</strong> telah kami terima.</p>
<p><strong>Judul:</strong> {{judul}}<br>
<strong>Waktu Pelaksanaan:</strong> {{tanggal_pelaksanaan}}<br>
<strong>Nomor Surat Izin:</strong> {{nomor_surat_izin}}<br>
<strong>Status:</strong> {{status}}</p>
<p>Tim DIKLAT akan memverifikasi data dan dokumen pasca kegiatan Anda. {{tautan_konfirmasi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
            'COMPLETION_REVISION_REQUIRED' => [
                'name' => 'Revisi Konfirmasi Selesai Kegiatan',
                'subject' => 'Perbaikan Konfirmasi Selesai Kegiatan — {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Konfirmasi selesai kegiatan untuk permohonan <strong>{{nomor_pengajuan}}</strong> memerlukan perbaikan.</p>
<p><strong>Catatan petugas:</strong><br>{{catatan_revisi}}</p>
<p>Status: <strong>{{status}}</strong></p>
<p>Silakan perbaiki bagian yang diminta melalui portal. {{tautan_konfirmasi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
            'COMPLETION_APPROVED' => [
                'name' => 'Penyelesaian Kegiatan Disetujui',
                'subject' => 'Penyelesaian Kegiatan {{nomor_pengajuan}} Disetujui',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Konfirmasi selesai kegiatan <strong>{{jenis_kegiatan}}</strong> untuk permohonan <strong>{{nomor_pengajuan}}</strong> telah <strong>disetujui</strong>.</p>
<p>Catatan: {{catatan_verifikasi}}</p>
<p>Surat Keterangan Selesai akan dikirim melalui email terpisah dan dapat diunduh pada menu Kegiatan Saya.</p>
<p>Terima kasih.</p>
HTML,
            ],
            'COMPLETION_REJECTED' => [
                'name' => 'Konfirmasi Selesai Kegiatan Ditolak',
                'subject' => 'Konfirmasi Selesai Kegiatan {{nomor_pengajuan}} Ditolak',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Mohon maaf, konfirmasi selesai kegiatan untuk permohonan <strong>{{nomor_pengajuan}}</strong> <strong>ditolak</strong>.</p>
<p><strong>Alasan:</strong><br>{{catatan_penolakan}}</p>
<p>Status: {{status}}. Silakan hubungi bagian DIKLAT untuk informasi lebih lanjut.</p>
<p>Terima kasih.</p>
HTML,
            ],
            'COMPLETION_LETTER_ISSUED' => [
                'name' => 'Surat Keterangan Selesai Terbit',
                'subject' => 'Surat Keterangan Selesai {{nomor_surat}} — {{nomor_pengajuan}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_pemohon}},</p>
<p>Surat Keterangan Telah Selesai Melaksanakan {{jenis_kegiatan}} untuk permohonan <strong>{{nomor_pengajuan}}</strong> telah diterbitkan.</p>
<p><strong>Nomor Surat:</strong> {{nomor_surat}}<br>
<strong>Tanggal Terbit:</strong> {{tanggal_terbit}}<br>
<strong>Status:</strong> {{status}}</p>
<p>Surat terlampir dalam email ini. Keaslian surat dapat diperiksa melalui QR code atau tautan berikut: {{tautan_verifikasi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
        ];

        foreach ($templates as $code => $template) {
            EmailTemplate::query()->withTrashed()->firstOrCreate(
                ['code' => $code],
                array_merge($template, ['is_active' => true]),
            );
        }
    }
}
