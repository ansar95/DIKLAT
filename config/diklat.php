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
        'reports' => true,
        'settings' => true,
        'ui_kit' => true,
        'roles_permissions' => true,
    ],

];
