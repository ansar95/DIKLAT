<?php

return [

    'modules' => [
        'dashboard' => 'Dashboard',
        'applicants' => 'Pemohon',
        'applications' => 'Pengajuan',
        'verification' => 'Verifikasi Berkas',
        'tariff' => 'Tarif & Invoice',
        'payments' => 'Pembayaran',
        'payment_verification' => 'Verifikasi Pembayaran',
        'approvals' => 'Persetujuan',
        'letters' => 'Surat Izin',
        'reports' => 'Laporan',
        'settings' => 'Pengaturan',
        'users' => 'Pengguna',
        'roles' => 'Peran',
        'permissions' => 'Izin Akses',
        'login_logs' => 'Log Login',
        'profile' => 'Profil',
        'master_data' => 'Master Data',
    ],

    'definitions' => [
        'dashboard' => [
            ['name' => 'dashboard.view', 'label' => 'Lihat Dashboard'],
        ],
        'applicants' => [
            ['name' => 'applicants.view', 'label' => 'Lihat Pemohon'],
            ['name' => 'applicants.create', 'label' => 'Tambah Pemohon'],
            ['name' => 'applicants.update', 'label' => 'Ubah Pemohon'],
            ['name' => 'applicants.delete', 'label' => 'Hapus Pemohon'],
            ['name' => 'applicants.export', 'label' => 'Ekspor Pemohon'],
        ],
        'applications' => [
            ['name' => 'applications.view', 'label' => 'Lihat Pengajuan'],
            ['name' => 'applications.create', 'label' => 'Buat Pengajuan'],
            ['name' => 'applications.update', 'label' => 'Ubah Pengajuan'],
            ['name' => 'applications.delete', 'label' => 'Hapus Pengajuan'],
            ['name' => 'applications.submit', 'label' => 'Kirim Pengajuan'],
        ],
        'verification' => [
            ['name' => 'verification.view', 'label' => 'Lihat Antrian Verifikasi'],
            ['name' => 'verification.verify', 'label' => 'Verifikasi Berkas'],
            ['name' => 'verification.approve', 'label' => 'Setujui Verifikasi'],
            ['name' => 'verification.reject', 'label' => 'Tolak Verifikasi'],
            ['name' => 'verification.request_revision', 'label' => 'Minta Revisi'],
        ],
        'tariff' => [
            ['name' => 'tariff.view', 'label' => 'Lihat Tarif'],
            ['name' => 'tariff.set', 'label' => 'Tetapkan Tarif'],
            ['name' => 'tariff.edit', 'label' => 'Ubah Tarif'],
            ['name' => 'tariff.generate_invoice', 'label' => 'Terbitkan Invoice'],
        ],
        'payments' => [
            ['name' => 'payments.view', 'label' => 'Lihat Pembayaran'],
        ],
        'payment_verification' => [
            ['name' => 'payment_verification.view', 'label' => 'Lihat Verifikasi Pembayaran'],
            ['name' => 'payment_verification.approve', 'label' => 'Setujui Pembayaran'],
            ['name' => 'payment_verification.reject', 'label' => 'Tolak Pembayaran'],
            ['name' => 'payment_verification.request_reupload', 'label' => 'Minta Upload Ulang'],
        ],
        'approvals' => [
            ['name' => 'approvals.view', 'label' => 'Lihat Persetujuan'],
            ['name' => 'approvals.approve', 'label' => 'Setujui Pengajuan'],
            ['name' => 'approvals.reject', 'label' => 'Tolak Pengajuan'],
            ['name' => 'approvals.return', 'label' => 'Kembalikan Pengajuan'],
        ],
        'letters' => [
            ['name' => 'letters.generate', 'label' => 'Generate Surat'],
            ['name' => 'letters.download', 'label' => 'Unduh Surat'],
            ['name' => 'letters.send_email', 'label' => 'Kirim Surat via Email'],
            ['name' => 'letters.verify', 'label' => 'Verifikasi Surat'],
        ],
        'reports' => [
            ['name' => 'reports.view', 'label' => 'Lihat Laporan'],
            ['name' => 'reports.export', 'label' => 'Ekspor Laporan'],
            ['name' => 'reports.print', 'label' => 'Cetak Laporan'],
        ],
        'settings' => [
            ['name' => 'settings.view', 'label' => 'Lihat Pengaturan'],
            ['name' => 'settings.update', 'label' => 'Ubah Pengaturan'],
        ],
        'users' => [
            ['name' => 'users.view', 'label' => 'Lihat Pengguna'],
            ['name' => 'users.create', 'label' => 'Tambah Pengguna'],
            ['name' => 'users.update', 'label' => 'Ubah Pengguna'],
            ['name' => 'users.delete', 'label' => 'Hapus Pengguna'],
            ['name' => 'users.reset_password', 'label' => 'Reset Password'],
            ['name' => 'users.manage_roles', 'label' => 'Kelola Peran Pengguna'],
            ['name' => 'users.manage_permissions', 'label' => 'Kelola Override Izin'],
        ],
        'roles' => [
            ['name' => 'roles.view', 'label' => 'Lihat Peran'],
            ['name' => 'roles.create', 'label' => 'Tambah Peran'],
            ['name' => 'roles.update', 'label' => 'Ubah Peran'],
            ['name' => 'roles.delete', 'label' => 'Hapus Peran'],
            ['name' => 'roles.manage_permissions', 'label' => 'Kelola Izin Peran'],
        ],
        'permissions' => [
            ['name' => 'permissions.view', 'label' => 'Lihat Izin Akses'],
            ['name' => 'permissions.create', 'label' => 'Tambah Izin Akses'],
            ['name' => 'permissions.update', 'label' => 'Ubah Izin Akses'],
            ['name' => 'permissions.delete', 'label' => 'Hapus Izin Akses'],
        ],
        'login_logs' => [
            ['name' => 'login_logs.view', 'label' => 'Lihat Log Login'],
            ['name' => 'login_logs.export', 'label' => 'Ekspor Log Login'],
        ],
        'profile' => [
            ['name' => 'profile.view', 'label' => 'Lihat Profil'],
            ['name' => 'profile.update', 'label' => 'Ubah Profil'],
        ],
        'master_data' => [
            ['name' => 'master_data.view', 'label' => 'Lihat Master Data'],
            ['name' => 'master_data.manage', 'label' => 'Kelola Master Data'],
        ],
    ],

];
