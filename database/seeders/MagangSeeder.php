<?php

namespace Database\Seeders;

use App\Models\Master\AssessmentPredicate;
use App\Models\Master\EmailTemplate;
use App\Models\Master\LetterTemplate;
use App\Models\Master\MonitoringAspect;
use App\Models\Master\ServiceRequirement;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Enums\LetterType;
use App\Support\Enums\MonitoringAssessmentType;
use App\Support\Enums\RequirementCategory;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: aman dijalankan ulang pada database yang sudah berjalan.
 */
class MagangSeeder extends Seeder
{
    protected const VERIFICATION_PERMISSIONS = [
        'magang_verification.view',
        'magang_verification.verify',
        'magang_verification.approve',
        'magang_verification.request_revision',
        'magang_verification.reject',
    ];

    public function run(): void
    {
        $this->seedPermissions();
        $this->seedRequirements();
        $this->seedEmailTemplates();
        $this->seedMonitoringAspects();
        $this->seedAssessmentPredicates();
        $this->seedCompletionLetterTemplate();
    }

    /**
     * Predikat default sesuai format lembar (A, B+, B, C+, C, D) tanpa rentang nilai: rentang hanya diisi
     * melalui Master Predikat setelah ditetapkan resmi oleh DIKLAT. Kode yang sudah ada tidak ditimpa.
     */
    protected function seedAssessmentPredicates(): void
    {
        foreach (['A', 'B+', 'B', 'C+', 'C', 'D'] as $index => $code) {
            AssessmentPredicate::query()->withTrashed()->firstOrCreate(
                ['code' => $code],
                ['name' => $code, 'is_active' => true, 'sort_order' => $index + 1],
            );
        }
    }

    /**
     * Aspek default lembar pemantauan. Hanya dibuat bila kode belum ada agar perubahan DIKLAT tidak tertimpa.
     */
    protected function seedMonitoringAspects(): void
    {
        $defaults = [
            'KEHADIRAN' => ['Kehadiran', 'Peserta hadir sesuai jadwal dinas.'],
            'PAKAIAN' => ['Pakaian', 'Seragam dan atribut sesuai ketentuan.'],
            'KEPATUHAN' => ['Kepatuhan', 'Mematuhi tata tertib dan SOP ruangan.'],
            'KOMUNIKASI' => ['Komunikasi', 'Berkomunikasi dengan sopan kepada pasien dan staf.'],
            'RESPON' => ['Respon', 'Tanggap terhadap arahan dan kebutuhan pasien.'],
            'KEAKTIFAN' => ['Keaktifan', 'Aktif dan berinisiatif dalam kegiatan ruangan.'],
        ];

        $order = 0;

        foreach ($defaults as $code => [$name, $description]) {
            $order++;

            MonitoringAspect::query()->withTrashed()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'assessment_type' => MonitoringAssessmentType::YesNo->value,
                    'sort_order' => $order,
                    'is_required' => true,
                    'is_active' => true,
                    'description' => $description,
                ],
            );
        }
    }

    protected function seedPermissions(): void
    {
        $baseOrder = (int) Permission::query()->max('sort_order');
        $index = 0;

        foreach (['magang', 'magang_verification', 'magang_tariff', 'magang_payment', 'magang_portal', 'magang_orientation', 'magang_placement', 'magang_monitoring', 'magang_assessment', 'magang_seminar', 'magang_surat_selesai'] as $module) {
            foreach (config("permissions.definitions.{$module}", []) as $item) {
                $index++;

                Permission::query()->updateOrCreate(
                    ['name' => $item['name'], 'guard_name' => 'web'],
                    [
                        'module' => $module,
                        'label' => $item['label'] ?? $item['name'],
                        'description' => $item['description'] ?? null,
                        'sort_order' => Permission::query()->where('name', $item['name'])->value('sort_order') ?? ($baseOrder + $index),
                    ],
                );
            }
        }

        $magangAll = ['magang.view', 'magang.create', 'magang.update', 'magang.delete'];
        $tariffAll = ['magang_tariff.view', 'magang_tariff.create', 'magang_tariff.edit', 'magang_tariff.override'];
        $paymentAll = ['magang_payment.view', 'magang_payment.verify'];
        $portalAll = ['magang_portal.view', 'magang_portal.pay', 'magang_portal.seminar'];
        $orientationAll = [
            'magang_orientation.view', 'magang_orientation.create', 'magang_orientation.edit', 'magang_orientation.schedule',
            'magang_orientation.attendance', 'magang_orientation.complete', 'magang_orientation.cancel',
        ];
        $placementAll = [
            'magang_placement.view', 'magang_placement.create', 'magang_placement.edit',
            'magang_placement.cancel', 'magang_placement.bulk_assign',
        ];
        $monitoringAll = [
            'magang_monitoring.view', 'magang_monitoring.view_all', 'magang_monitoring.create',
            'magang_monitoring.edit', 'magang_monitoring.complete',
        ];
        $assessmentAll = [
            'magang_assessment.view', 'magang_assessment.create', 'magang_assessment.edit', 'magang_assessment.finalize',
        ];
        $seminarAll = [
            'magang_seminar.view', 'magang_seminar.create', 'magang_seminar.verify', 'magang_seminar.schedule',
            'magang_seminar.attendance', 'magang_seminar.complete', 'magang_seminar.cancel',
        ];
        $suratSelesaiAll = [
            'magang_surat_selesai.view', 'magang_surat_selesai.create', 'magang_surat_selesai.issue', 'magang_surat_selesai.download',
            'magang_surat_selesai.reissue', 'magang_surat_selesai.cancel', 'magang_surat_selesai.verify',
        ];

        Role::query()->firstOrCreate(
            ['name' => 'Pemohon Magang', 'guard_name' => 'web'],
            [
                'label' => 'Pemohon Magang',
                'description' => 'Akun portal per permohonan magang: memantau peserta dan membayar tagihan.',
                'color' => '#0EA5E9',
                'is_active' => true,
            ],
        );

        $roleMap = [
            'Super Admin' => [...$magangAll, ...self::VERIFICATION_PERMISSIONS, ...$tariffAll, ...$paymentAll, ...$portalAll, ...$orientationAll, ...$placementAll, ...$monitoringAll, ...$assessmentAll, 'magang_assessment.revision', ...$seminarAll, ...$suratSelesaiAll],
            'Admin Diklat' => [...$magangAll, ...self::VERIFICATION_PERMISSIONS, ...$tariffAll, ...$paymentAll, ...$orientationAll, ...$placementAll, ...$monitoringAll, ...$assessmentAll, ...$seminarAll, ...$suratSelesaiAll],
            'Verifikator Berkas' => ['magang.view', ...self::VERIFICATION_PERMISSIONS],
            'Petugas Keuangan' => ['magang.view', 'magang_tariff.view', 'magang_tariff.create', 'magang_tariff.edit', 'magang_payment.view'],
            'Verifikator Pembayaran' => ['magang.view', 'magang_tariff.view', ...$paymentAll],
            'Direktur' => ['magang.view', 'magang_verification.view', 'magang_tariff.view', 'magang_payment.view', 'magang_orientation.view', 'magang_placement.view', 'magang_monitoring.view', 'magang_monitoring.view_all', 'magang_assessment.view', 'magang_seminar.view', 'magang_surat_selesai.view', 'magang_surat_selesai.download', 'magang_surat_selesai.verify'],
            'Pemohon Magang' => [...$portalAll, 'profile.view', 'profile.update'],
        ];

        foreach ($roleMap as $roleName => $permissionNames) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();

            if ($role) {
                $role->givePermissionTo(Permission::query()->where('guard_name', 'web')->whereIn('name', $permissionNames)->pluck('name')->all());
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function seedRequirements(): void
    {
        $exists = ServiceRequirement::query()
            ->withTrashed()
            ->whereNull('service_id')
            ->where('category', RequirementCategory::Internship->value)
            ->where('code', 'SURAT_PENGANTAR_KAMPUS')
            ->exists();

        if ($exists) {
            return;
        }

        ServiceRequirement::query()->create([
            'service_id' => null,
            'code' => 'SURAT_PENGANTAR_KAMPUS',
            'name' => 'Surat Pengantar Kampus',
            'category' => RequirementCategory::Internship->value,
            'is_required' => true,
            'allowed_mimes' => implode(',', (array) config('diklat.magang.letter_mimes', ['pdf', 'jpg', 'jpeg', 'png'])),
            'max_size_kb' => (int) config('diklat.uploads.max_kb', 2048),
            'notes' => 'Surat pengantar dari kampus/institusi untuk masing-masing peserta magang.',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    /**
     * Variabel: nama_peserta, nomor_registrasi, status, catatan, instruksi, institusi, program_studi, nomor_surat.
     */
    protected function seedEmailTemplates(): void
    {
        $templates = [
            'MAGANG_VERIFICATION_RECEIVED' => [
                'name' => 'Pendaftaran Magang Diterima untuk Verifikasi',
                'subject' => 'Pendaftaran Magang {{nomor_registrasi}} Diterima untuk Verifikasi',
                'body' => <<<'HTML'
<p>Yth. {{nama_peserta}},</p>
<p>Pendaftaran magang Anda di RSUD Daya telah kami terima dan sedang menunggu verifikasi.</p>
<p><strong>Nomor Registrasi:</strong> {{nomor_registrasi}}<br>
<strong>Institusi:</strong> {{institusi}}<br>
<strong>Program Studi:</strong> {{program_studi}}<br>
<strong>Status:</strong> {{status}}</p>
<p>{{instruksi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
            'MAGANG_REVISION_REQUIRED' => [
                'name' => 'Pendaftaran Magang Perlu Revisi',
                'subject' => 'Perbaikan Pendaftaran Magang — {{nomor_registrasi}}',
                'body' => <<<'HTML'
<p>Yth. {{nama_peserta}},</p>
<p>Data/dokumen pendaftaran magang Anda dengan nomor registrasi <strong>{{nomor_registrasi}}</strong> memerlukan perbaikan.</p>
<p><strong>Catatan petugas:</strong><br>{{catatan}}</p>
<p><strong>Status:</strong> {{status}}</p>
<p>{{instruksi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
            'MAGANG_REJECTED' => [
                'name' => 'Pendaftaran Magang Ditolak',
                'subject' => 'Pendaftaran Magang {{nomor_registrasi}} Ditolak',
                'body' => <<<'HTML'
<p>Yth. {{nama_peserta}},</p>
<p>Mohon maaf, pendaftaran magang Anda dengan nomor registrasi <strong>{{nomor_registrasi}}</strong> <strong>ditolak</strong>.</p>
<p><strong>Alasan:</strong><br>{{catatan}}</p>
<p><strong>Status:</strong> {{status}}</p>
<p>{{instruksi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
            'MAGANG_VERIFICATION_APPROVED' => [
                'name' => 'Pendaftaran Magang Lolos Verifikasi',
                'subject' => 'Pendaftaran Magang {{nomor_registrasi}} Lolos Verifikasi',
                'body' => <<<'HTML'
<p>Yth. {{nama_peserta}},</p>
<p>Selamat, pendaftaran magang Anda dengan nomor registrasi <strong>{{nomor_registrasi}}</strong> telah <strong>lolos verifikasi</strong>.</p>
<p><strong>Institusi:</strong> {{institusi}}<br>
<strong>Program Studi:</strong> {{program_studi}}<br>
<strong>Status:</strong> {{status}}</p>
<p>Catatan: {{catatan}}</p>
<p>{{instruksi}}</p>
<p>Terima kasih.</p>
HTML,
            ],
        ];

        $templates = array_merge($templates, $this->paymentEmailTemplates(), $this->orientationEmailTemplates(), $this->placementEmailTemplates(), $this->seminarEmailTemplates(), $this->completionLetterEmailTemplates());

        foreach ($templates as $code => $template) {
            EmailTemplate::query()->withTrashed()->firstOrCreate(
                ['code' => $code],
                array_merge($template, ['is_active' => true]),
            );
        }
    }

    /**
     * Variabel: nama_peserta, nomor_registrasi, institusi, program_studi, nomor_surat, nomor_invoice, nama_tarif,
     * nominal, status, jatuh_tempo, nama_bank, nomor_rekening, atas_nama, catatan, instruksi, url_portal.
     *
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    protected function paymentEmailTemplates(): array
    {
        $invoiceBlock = <<<'HTML'
<p><strong>Nomor Registrasi:</strong> {{nomor_registrasi}}<br>
<strong>Institusi:</strong> {{institusi}}<br>
<strong>Nomor Invoice:</strong> {{nomor_invoice}}<br>
<strong>Tarif:</strong> {{nama_tarif}}<br>
<strong>Nominal:</strong> {{nominal}}<br>
<strong>Status:</strong> {{status}}</p>
HTML;

        $footer = '<p>{{instruksi}}</p><p>Portal permohonan: <a href="{{url_portal}}">{{url_portal}}</a></p><p>Terima kasih.</p>';

        return [
            'MAGANG_TARIFF_DETERMINED' => [
                'name' => 'Tarif Magang Ditetapkan',
                'subject' => 'Tarif Magang Ditetapkan — {{nomor_registrasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Tarif magang Anda telah ditetapkan.</p>\n{$invoiceBlock}\n<p>Catatan: {{catatan}}</p>\n{$footer}",
            ],
            'MAGANG_INVOICE_ISSUED' => [
                'name' => 'Invoice Magang Diterbitkan',
                'subject' => 'Invoice {{nomor_invoice}} — Pembayaran Magang RSUD Daya',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Invoice pembayaran magang telah diterbitkan.</p>\n{$invoiceBlock}\n<p><strong>Jatuh Tempo:</strong> {{jatuh_tempo}}<br>\n<strong>Rekening:</strong> {{nama_bank}} {{nomor_rekening}} a.n. {{atas_nama}}</p>\n{$footer}",
            ],
            'MAGANG_PAYMENT_RECEIVED' => [
                'name' => 'Bukti Pembayaran Magang Diterima',
                'subject' => 'Bukti Pembayaran {{nomor_invoice}} Diterima',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Bukti pembayaran magang Anda telah kami terima.</p>\n{$invoiceBlock}\n{$footer}",
            ],
            'MAGANG_PAYMENT_REVISION_REQUIRED' => [
                'name' => 'Bukti Pembayaran Magang Perlu Perbaikan',
                'subject' => 'Perbaikan Bukti Pembayaran {{nomor_invoice}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Bukti pembayaran magang Anda memerlukan perbaikan.</p>\n{$invoiceBlock}\n<p><strong>Catatan petugas:</strong><br>{{catatan}}</p>\n{$footer}",
            ],
            'MAGANG_PAYMENT_REJECTED' => [
                'name' => 'Pembayaran Magang Ditolak',
                'subject' => 'Pembayaran {{nomor_invoice}} Ditolak',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Mohon maaf, pembayaran magang Anda <strong>ditolak</strong>.</p>\n{$invoiceBlock}\n<p><strong>Alasan:</strong><br>{{catatan}}</p>\n{$footer}",
            ],
            'MAGANG_PAYMENT_APPROVED' => [
                'name' => 'Pembayaran Magang Lunas',
                'subject' => 'Pembayaran {{nomor_invoice}} Lunas',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Pembayaran magang Anda telah diverifikasi dan dinyatakan <strong>LUNAS</strong>.</p>\n{$invoiceBlock}\n{$footer}",
            ],
        ];
    }

    /**
     * Variabel: nama_peserta, nomor_registrasi, institusi, program_studi, kode_orientasi, judul_orientasi,
     * tanggal, waktu, lokasi, catatan, status, jadwal_sebelumnya, alasan, instruksi.
     *
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    protected function orientationEmailTemplates(): array
    {
        $scheduleBlock = <<<'HTML'
<p><strong>Nama:</strong> {{nama_peserta}}<br>
<strong>Nomor Registrasi:</strong> {{nomor_registrasi}}<br>
<strong>Institusi:</strong> {{institusi}}</p>
<p><strong>Kegiatan:</strong> {{judul_orientasi}} ({{kode_orientasi}})<br>
<strong>Tanggal:</strong> {{tanggal}}<br>
<strong>Waktu:</strong> {{waktu}}<br>
<strong>Lokasi:</strong> {{lokasi}}<br>
<strong>Catatan:</strong> {{catatan}}</p>
HTML;

        $footer = '<p>{{instruksi}}</p><p>Terima kasih.</p>';

        return [
            'MAGANG_ORIENTATION_SCHEDULED' => [
                'name' => 'Jadwal Orientasi Magang',
                'subject' => 'Jadwal Orientasi Magang — {{tanggal}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Anda telah dijadwalkan mengikuti <strong>Orientasi Magang</strong> di RSUD Daya.</p>\n{$scheduleBlock}\n{$footer}",
            ],
            'MAGANG_ORIENTATION_UPDATED' => [
                'name' => 'Perubahan Jadwal Orientasi Magang',
                'subject' => 'Perubahan Jadwal Orientasi Magang — {{kode_orientasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Jadwal Orientasi Magang Anda telah <strong>diubah</strong>. Jadwal terbaru:</p>\n{$scheduleBlock}\n<p><strong>Jadwal sebelumnya:</strong> {{jadwal_sebelumnya}}<br>\n<strong>Keterangan perubahan:</strong> {{alasan}}</p>\n{$footer}",
            ],
            'MAGANG_ORIENTATION_CANCELLED' => [
                'name' => 'Pembatalan Jadwal Orientasi Magang',
                'subject' => 'Pembatalan Jadwal Orientasi Magang — {{kode_orientasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Mohon maaf, jadwal Orientasi Magang berikut <strong>dibatalkan</strong>.</p>\n{$scheduleBlock}\n<p><strong>Alasan pembatalan:</strong><br>{{alasan}}</p>\n{$footer}",
            ],
            'MAGANG_ORIENTATION_RESCHEDULED' => [
                'name' => 'Jadwal Ulang Orientasi Magang',
                'subject' => 'Jadwal Ulang Orientasi Magang — {{tanggal}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Anda telah <strong>dijadwalkan ulang</strong> untuk mengikuti Orientasi Magang. Jadwal baru:</p>\n{$scheduleBlock}\n<p><strong>Jadwal sebelumnya:</strong> {{jadwal_sebelumnya}}</p>\n{$footer}",
            ],
        ];
    }

    /**
     * Variabel: nama_peserta, nomor_registrasi, institusi, program_studi, periode, tanggal_mulai, tanggal_selesai,
     * ruangan, ci, catatan, masa_magang, penempatan_sebelumnya, alasan, instruksi.
     *
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    protected function placementEmailTemplates(): array
    {
        $placementBlock = <<<'HTML'
<p><strong>Nama:</strong> {{nama_peserta}}<br>
<strong>Nomor Registrasi:</strong> {{nomor_registrasi}}<br>
<strong>Institusi:</strong> {{institusi}}</p>
<p><strong>Periode:</strong> {{periode}}<br>
<strong>Tanggal Mulai:</strong> {{tanggal_mulai}}<br>
<strong>Tanggal Selesai:</strong> {{tanggal_selesai}}<br>
<strong>Ruangan:</strong> {{ruangan}}<br>
<strong>Clinical Instructor (CI):</strong> {{ci}}<br>
<strong>Catatan:</strong> {{catatan}}</p>
HTML;

        $footer = '<p>{{instruksi}}</p><p>Terima kasih.</p>';

        return [
            'MAGANG_PLACEMENT_ASSIGNED' => [
                'name' => 'Penempatan Magang Ditentukan',
                'subject' => 'Penempatan Magang Anda telah ditentukan — {{periode}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p><strong>Penempatan Magang Anda telah ditentukan.</strong></p>\n{$placementBlock}\n{$footer}",
            ],
            'MAGANG_PLACEMENT_UPDATED' => [
                'name' => 'Perubahan Penempatan Magang',
                'subject' => 'Perubahan Penempatan Magang — {{periode}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Penempatan magang Anda telah <strong>diubah</strong> sebelum periode dimulai. Penempatan terbaru:</p>\n{$placementBlock}\n<p><strong>Penempatan sebelumnya:</strong> {{penempatan_sebelumnya}}<br>\n<strong>Keterangan perubahan:</strong> {{alasan}}</p>\n{$footer}",
            ],
            'MAGANG_PLACEMENT_CANCELLED' => [
                'name' => 'Pembatalan Penempatan Magang',
                'subject' => 'Pembatalan Penempatan Magang — {{periode}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Mohon maaf, penempatan magang berikut <strong>dibatalkan</strong>.</p>\n{$placementBlock}\n<p><strong>Alasan pembatalan:</strong><br>{{alasan}}</p>\n{$footer}",
            ],
        ];
    }

    /**
     * Variabel: nama_peserta, nomor_registrasi, institusi, program_studi, masa_magang, judul_seminar, tanggal_pengajuan,
     * kode_seminar, tanggal, waktu, lokasi, catatan, status, jadwal_sebelumnya, alasan, instruksi, url_portal.
     *
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    protected function seminarEmailTemplates(): array
    {
        $pesertaBlock = <<<'HTML'
<p><strong>Nama:</strong> {{nama_peserta}}<br>
<strong>Nomor Registrasi:</strong> {{nomor_registrasi}}<br>
<strong>Institusi:</strong> {{institusi}}<br>
<strong>Judul Seminar:</strong> {{judul_seminar}}<br>
<strong>Status:</strong> {{status}}</p>
HTML;

        $scheduleBlock = <<<'HTML'
<p><strong>Kode Seminar:</strong> {{kode_seminar}}<br>
<strong>Tanggal:</strong> {{tanggal}}<br>
<strong>Waktu:</strong> {{waktu}}<br>
<strong>Lokasi:</strong> {{lokasi}}<br>
<strong>Catatan:</strong> {{catatan}}</p>
HTML;

        $footer = '<p>{{instruksi}}</p><p>Portal permohonan: <a href="{{url_portal}}">{{url_portal}}</a></p><p>Terima kasih.</p>';

        return [
            'MAGANG_SEMINAR_SUBMITTED' => [
                'name' => 'Pengajuan Seminar Magang Diterima',
                'subject' => 'Pengajuan Seminar Magang Diterima — {{nomor_registrasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Pengajuan seminar magang Anda telah kami terima pada {{tanggal_pengajuan}}.</p>\n{$pesertaBlock}\n{$footer}",
            ],
            'MAGANG_SEMINAR_REVISION_REQUIRED' => [
                'name' => 'Pengajuan Seminar Magang Perlu Revisi',
                'subject' => 'Pengajuan Seminar Magang Perlu Revisi — {{nomor_registrasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Pengajuan seminar magang Anda memerlukan <strong>revisi</strong>.</p>\n{$pesertaBlock}\n<p><strong>Catatan petugas:</strong><br>{{catatan}}</p>\n{$footer}",
            ],
            'MAGANG_SEMINAR_REJECTED' => [
                'name' => 'Pengajuan Seminar Magang Ditolak',
                'subject' => 'Pengajuan Seminar Magang Ditolak — {{nomor_registrasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Mohon maaf, pengajuan seminar magang Anda <strong>ditolak</strong>.</p>\n{$pesertaBlock}\n<p><strong>Alasan:</strong><br>{{catatan}}</p>\n{$footer}",
            ],
            'MAGANG_SEMINAR_APPROVED' => [
                'name' => 'Pengajuan Seminar Magang Disetujui',
                'subject' => 'Pengajuan Seminar Magang Disetujui — {{nomor_registrasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Pengajuan seminar magang Anda telah <strong>disetujui</strong>.</p>\n{$pesertaBlock}\n{$footer}",
            ],
            'MAGANG_SEMINAR_SCHEDULED' => [
                'name' => 'Jadwal Seminar Magang',
                'subject' => 'Jadwal Seminar Magang — {{tanggal}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Anda telah dijadwalkan mengikuti <strong>Seminar Magang</strong> di RSUD Daya.</p>\n{$pesertaBlock}\n{$scheduleBlock}\n<p><strong>Jadwal sebelumnya:</strong> {{jadwal_sebelumnya}}</p>\n{$footer}",
            ],
            'MAGANG_SEMINAR_UPDATED' => [
                'name' => 'Perubahan Jadwal Seminar Magang',
                'subject' => 'Perubahan Jadwal Seminar Magang — {{kode_seminar}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Jadwal Seminar Magang Anda telah <strong>diubah</strong>. Jadwal terbaru:</p>\n{$scheduleBlock}\n<p><strong>Jadwal sebelumnya:</strong> {{jadwal_sebelumnya}}<br>\n<strong>Keterangan perubahan:</strong> {{alasan}}</p>\n{$footer}",
            ],
            'MAGANG_SEMINAR_CANCELLED' => [
                'name' => 'Pembatalan Jadwal Seminar Magang',
                'subject' => 'Pembatalan Jadwal Seminar Magang — {{kode_seminar}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Mohon maaf, jadwal Seminar Magang berikut <strong>dibatalkan</strong>.</p>\n{$scheduleBlock}\n<p><strong>Alasan pembatalan:</strong><br>{{alasan}}</p>\n{$footer}",
            ],
            'MAGANG_SEMINAR_COMPLETED' => [
                'name' => 'Seminar Magang Selesai',
                'subject' => 'Seminar Magang Selesai — {{nomor_registrasi}}',
                'body' => "<p>Yth. {{nama_peserta}},</p>\n<p>Seminar magang Anda telah <strong>selesai</strong> dilaksanakan.</p>\n{$pesertaBlock}\n{$scheduleBlock}\n{$footer}",
            ],
        ];
    }

    /**
     * Variabel: nama_peserta, nomor_registrasi, institusi, program_studi, nomor_surat, tanggal_surat,
     * periode_magang, url_verifikasi. PDF surat dilampirkan otomatis.
     *
     * @return array<string, array{name: string, subject: string, body: string}>
     */
    protected function completionLetterEmailTemplates(): array
    {
        return [
            'MAGANG_SURAT_SELESAI_ISSUED' => [
                'name' => 'Surat Keterangan Selesai Magang Diterbitkan',
                'subject' => 'Surat Keterangan Selesai Magang - RSUD Daya Kota Makassar',
                'body' => <<<'HTML'
<p>Yth. {{nama_peserta}},</p>
<p>Surat Keterangan Selesai Magang Anda telah <strong>diterbitkan</strong> oleh RSUD Daya Kota Makassar. Surat terlampir dalam format PDF.</p>
<p><strong>Nomor Surat:</strong> {{nomor_surat}}<br>
<strong>Tanggal Surat:</strong> {{tanggal_surat}}<br>
<strong>Nomor Registrasi:</strong> {{nomor_registrasi}}<br>
<strong>Institusi:</strong> {{institusi}}<br>
<strong>Program Studi:</strong> {{program_studi}}<br>
<strong>Periode Magang:</strong> {{periode_magang}}</p>
<p>Keaslian surat dapat diverifikasi melalui QR Code pada surat atau tautan berikut: <a href="{{url_verifikasi}}">{{url_verifikasi}}</a></p>
<p>Terima kasih.</p>
HTML,
            ],
        ];
    }

    /**
     * Template contoh (DRAFT, nonaktif) jenis Surat Keterangan Selesai Magang. Harus ditinjau dan diaktifkan
     * DIKLAT melalui Master Template Surat sebelum dipakai. Tidak menimpa template yang sudah ada.
     */
    protected function seedCompletionLetterTemplate(): void
    {
        LetterTemplate::query()->withTrashed()->firstOrCreate(
            ['letter_type' => LetterType::MagangCompletion->value, 'name' => 'DRAFT - Contoh Surat Keterangan Selesai Magang'],
            [
                'service_id' => null,
                'version' => '0.1',
                'is_active' => false,
                'body' => <<<'HTML'
<p class="judul-surat"><u>SURAT KETERANGAN SELESAI MAGANG</u></p>
<p class="nomor-surat">Nomor : {{nomor_surat}}</p>
<p class="paragraf">Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
<table class="surat-detail lebar">
<tbody>
<tr><td class="d-label">Nama</td><td class="d-colon">:</td><td class="d-value">{{nama_pemohon}}</td></tr>
<tr><td class="d-label">NIM</td><td class="d-colon">:</td><td class="d-value">{{nim}}</td></tr>
<tr><td class="d-label">Tempat/Tanggal Lahir</td><td class="d-colon">:</td><td class="d-value">{{tempat_lahir}}, {{tanggal_lahir}}</td></tr>
<tr><td class="d-label">Jenis Kelamin</td><td class="d-colon">:</td><td class="d-value">{{jenis_kelamin}}</td></tr>
<tr><td class="d-label">Institusi</td><td class="d-colon">:</td><td class="d-value">{{nama_institusi}}</td></tr>
<tr><td class="d-label">Program Studi/Jenjang</td><td class="d-colon">:</td><td class="d-value">{{program_studi}} ({{jenjang}})</td></tr>
<tr><td class="d-label">Nomor Registrasi</td><td class="d-colon">:</td><td class="d-value">{{nomor_registrasi}}</td></tr>
</tbody>
</table>
<p class="paragraf">telah menyelesaikan kegiatan magang di RSUD Daya Kota Makassar terhitung mulai tanggal {{tanggal_mulai_magang}} sampai dengan {{tanggal_selesai_magang}} (total {{total_durasi_magang}}) dengan nilai akhir {{nilai_akhir}} dan predikat {{predikat}}.</p>
<p class="penutup">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
HTML,
            ],
        );
    }
}
