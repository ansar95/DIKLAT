<?php

return [

    'name' => env('DIKLAT_APP_NAME', 'DIKLAT RSUD Daya'),

    'institution' => [
        'name' => env('DIKLAT_INSTITUTION_NAME', 'RSUD Daya Kota Makassar'),
        'unit' => env('DIKLAT_UNIT_NAME', 'Bidang Pendidikan dan Pelatihan'),
        'city' => env('DIKLAT_CITY', 'Makassar'),
    ],

    'brand' => [
        'primary' => '#6E0323',
        'secondary' => '#14B8B1',
        'background' => '#F8FAFC',
        'surface' => '#FFFFFF',
        'border' => '#E5E7EB',
        'success' => '#16A34A',
        'warning' => '#F59E0B',
        'danger' => '#DC2626',
        'text_primary' => '#111827',
        'text_secondary' => '#6B7280',
    ],

    'pagination' => [
        'default' => 15,
        'options' => [10, 15, 25, 50, 100],
    ],

    'uploads' => [
        'disk' => env('DIKLAT_UPLOAD_DISK', 'public'),
        'max_kb' => (int) env('DIKLAT_UPLOAD_MAX_KB', 2048),
        'allowed_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
        'photo_mimes' => ['jpg', 'jpeg', 'png'],
        'photo_max_kb' => (int) env('DIKLAT_PHOTO_MAX_KB', 2048),
    ],

    /*
    |--------------------------------------------------------------------------
    | Nomor Registrasi Pengajuan
    |--------------------------------------------------------------------------
    |
    | Placeholder: {PREFIX}, {SERVICE}, {YEAR}, {MONTH}, {SEQ}
    | Contoh hasil: DIKLAT/PEN/2026/0001
    |
    */
    'registration' => [
        'format' => env('DIKLAT_REGISTRATION_FORMAT', '{PREFIX}/{SERVICE}/{YEAR}/{SEQ}'),
        'prefix' => env('DIKLAT_REGISTRATION_PREFIX', 'DIKLAT'),
        'sequence_padding' => (int) env('DIKLAT_REGISTRATION_SEQ_PADDING', 4),
    ],

    /*
    |--------------------------------------------------------------------------
    | Invoice & Pembayaran
    |--------------------------------------------------------------------------
    |
    | Placeholder nomor: {PREFIX}, {YEAR}, {MONTH}, {SEQ}
    | Contoh: DIKLAT/INV/2026/0001
    |
    */
    'invoice' => [
        'format' => env('DIKLAT_INVOICE_FORMAT', '{PREFIX}/INV/{YEAR}/{SEQ}'),
        'prefix' => env('DIKLAT_INVOICE_PREFIX', 'DIKLAT'),
        'sequence_padding' => (int) env('DIKLAT_INVOICE_SEQ_PADDING', 4),
        'sequence_code' => env('DIKLAT_INVOICE_SEQ_CODE', 'INV'),
        'payment_due_days' => (int) env('DIKLAT_PAYMENT_DUE_DAYS', 7),
    ],

    'payment' => [
        'proof_mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
        'proof_max_kb' => (int) env('DIKLAT_PAYMENT_PROOF_MAX_KB', env('DIKLAT_UPLOAD_MAX_KB', 2048)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Nomor Surat Izin
    |--------------------------------------------------------------------------
    |
    | Placeholder: {PREFIX}, {SERVICE}, {YEAR}, {MONTH}, {MONTH_ROMAN}, {SEQ}
    | Contoh: DIKLAT/SRT/PEN/2026/VIII/0001
    |
    */
    'letter' => [
        'format' => env('DIKLAT_LETTER_FORMAT', '{PREFIX}/SRT/{SERVICE}/{YEAR}/{SEQ}'),
        'prefix' => env('DIKLAT_LETTER_PREFIX', 'DIKLAT'),
        'sequence_padding' => (int) env('DIKLAT_LETTER_SEQ_PADDING', 4),
        'sequence_code' => env('DIKLAT_LETTER_SEQ_CODE', 'SRT'),
        'disk' => env('DIKLAT_LETTER_DISK', 'public'),
        'storage_path' => env('DIKLAT_LETTER_PATH', 'letters'),
        'letterhead_path' => env('DIKLAT_LETTERHEAD_PATH', 'letterheads'),
        'letterhead_mimes' => ['jpg', 'jpeg', 'png'],
        'letterhead_max_kb' => (int) env('DIKLAT_LETTERHEAD_MAX_KB', 2048),
    ],

    /*
    |--------------------------------------------------------------------------
    | Surat Keterangan Selesai Kegiatan
    |--------------------------------------------------------------------------
    |
    | Mengikuti format nomor surat izin; kode urutan (SRT) diganti dengan kode
    | di bawah ini, mis. DIKLAT/SKS/PEN/2026/0001.
    |
    */
    'completion_letter' => [
        'sequence_code' => env('DIKLAT_COMPLETION_LETTER_SEQ_CODE', 'SKS'),
    ],

    'completion' => [
        'disk' => env('DIKLAT_COMPLETION_DISK', 'public'),
        'storage_path' => env('DIKLAT_COMPLETION_PATH', 'completions'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Modul Magang
    |--------------------------------------------------------------------------
    |
    | Berkas disimpan pada disk privat dan hanya dapat diakses melalui route
    | yang terotorisasi. Ukuran maksimum surat masuk mengikuti uploads.max_kb.
    | Format nomor registrasi peserta: {PREFIX}, {YEAR}, {SEQ} → MAG-2026-000001
    |
    */
    'magang' => [
        'disk' => env('DIKLAT_MAGANG_DISK', 'local'),
        'storage_path' => env('DIKLAT_MAGANG_PATH', 'magang'),
        'letter_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
        'registration' => [
            'format' => env('DIKLAT_MAGANG_REGISTRATION_FORMAT', '{PREFIX}-{YEAR}-{SEQ}'),
            'prefix' => env('DIKLAT_MAGANG_REGISTRATION_PREFIX', 'MAG'),
            'sequence_padding' => (int) env('DIKLAT_MAGANG_REGISTRATION_SEQ_PADDING', 6),
            'sequence_code' => 'MAGANG',
        ],
        'invoice' => [
            'format' => env('DIKLAT_MAGANG_INVOICE_FORMAT', '{PREFIX}-{YEAR}-{SEQ}'),
            'prefix' => env('DIKLAT_MAGANG_INVOICE_PREFIX', 'INV-MAG'),
            'sequence_padding' => (int) env('DIKLAT_MAGANG_INVOICE_SEQ_PADDING', 6),
            'sequence_code' => 'MAGANG_INV',
            'payment_due_days' => (int) env('DIKLAT_MAGANG_PAYMENT_DUE_DAYS', 7),
        ],
        'payment' => [
            'proof_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
            'proof_max_kb' => (int) env('DIKLAT_MAGANG_PAYMENT_PROOF_MAX_KB', 2048),
        ],
        'orientation' => [
            'format' => env('DIKLAT_MAGANG_ORIENTATION_FORMAT', '{PREFIX}-{YEAR}-{SEQ}'),
            'prefix' => env('DIKLAT_MAGANG_ORIENTATION_PREFIX', 'ORI-MAG'),
            'sequence_padding' => (int) env('DIKLAT_MAGANG_ORIENTATION_SEQ_PADDING', 6),
            'sequence_code' => 'MAGANG_ORI',
            'timezone_label' => env('DIKLAT_MAGANG_ORIENTATION_TZ_LABEL', 'WITA'),
        ],
        'monitoring' => [
            // Batas jumlah monitoring per periode; null = tidak dibatasi.
            'max_entries_per_period' => env('DIKLAT_MAGANG_MONITORING_MAX_ENTRIES') !== null
                ? (int) env('DIKLAT_MAGANG_MONITORING_MAX_ENTRIES')
                : null,
        ],
        'final_assessment' => [
            // Metode default: yes_no (kualitatif), numeric, predicate, atau manual. Tidak ada rumus nilai bawaan.
            'default_method' => env('DIKLAT_MAGANG_ASSESSMENT_METHOD', 'yes_no'),
            'score_min' => 0,
            'score_max' => 100,
            'require_final_notes' => (bool) env('DIKLAT_MAGANG_ASSESSMENT_REQUIRE_NOTES', true),
            // Siap dinilai hanya bila seluruh periode valid sudah berakhir (selain lembarnya Selesai).
            'require_period_ended' => (bool) env('DIKLAT_MAGANG_ASSESSMENT_REQUIRE_PERIOD_ENDED', true),
        ],
        'seminar' => [
            'format' => env('DIKLAT_MAGANG_SEMINAR_FORMAT', '{PREFIX}-{YEAR}-{SEQ}'),
            'prefix' => env('DIKLAT_MAGANG_SEMINAR_PREFIX', 'SEM-MAG'),
            'sequence_padding' => (int) env('DIKLAT_MAGANG_SEMINAR_SEQ_PADDING', 6),
            'sequence_code' => 'MAGANG_SEM',
            'timezone_label' => env('DIKLAT_MAGANG_SEMINAR_TZ_LABEL', 'WITA'),
            // Pengajuan baru setelah pengajuan ditolak (pengajuan lama tetap tersimpan sebagai riwayat).
            'allow_resubmission_after_rejection' => (bool) env('DIKLAT_MAGANG_SEMINAR_ALLOW_RESUBMIT', false),
        ],
        'completion_letter' => [
            // Placeholder: {PREFIX}, {YEAR}, {SEQ}, {MONTH}, {MONTH_ROMAN}.
            'format' => env('DIKLAT_MAGANG_SKSM_FORMAT', '{PREFIX}/RSUD-DAYA/{SEQ}/{YEAR}'),
            'prefix' => env('DIKLAT_MAGANG_SKSM_PREFIX', 'SKSM'),
            'sequence_padding' => (int) env('DIKLAT_MAGANG_SKSM_SEQ_PADDING', 3),
            'sequence_code' => 'MAGANG_SKSM',
            // Disk privat: PDF hanya dapat diunduh melalui route yang memeriksa izin.
            'disk' => env('DIKLAT_MAGANG_SKSM_DISK', env('DIKLAT_MAGANG_DISK', 'local')),
            'storage_path' => env('DIKLAT_MAGANG_SKSM_PATH', 'magang/surat-selesai'),
        ],
    ],

    'ui' => [
        'sidebar_collapsed_cookie' => 'diklat_sidebar_collapsed',
        'theme_cookie' => 'diklat_theme',
        'default_theme' => 'light',
    ],

    'modules' => [
        'dashboard' => true,
        'master_data' => true,
        'applicants' => true,
        'applications' => true,
        'verification' => true,
        'tariff_determination' => true,
        'payments' => true,
        'payment_verification' => true,
        'approvals' => true,
        'workspace' => true,
        'letters' => true,
        'magang' => true,
        'reports' => true,
        'settings' => true,
        'ui_kit' => true,
        'roles_permissions' => true,
    ],

];
