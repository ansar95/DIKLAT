<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $letterNumber }}</title>
    <style>
        @page { margin: 1.5cm 2cm 1.8cm 2cm; }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 12px;
            color: #000;
            line-height: 1.45;
        }
        .header { text-align: center; border-bottom: 2.5px solid #6E0323; padding-bottom: 10px; margin-bottom: 14px; }
        .header-image { border-bottom: 2.5px solid #6E0323; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .header-image img { width: 100%; max-height: 115px; object-fit: contain; }
        .header h1 { margin: 0; font-size: 15px; color: #6E0323; text-transform: uppercase; }
        .header p { margin: 2px 0; font-size: 10.5px; }
        .body { margin: 0; text-align: justify; }
        .body .judul-surat,
        .body p.judul-surat {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 4px;
        }
        .body .nomor-surat,
        .body p.nomor-surat {
            text-align: center;
            margin: 0 0 12px;
            font-weight: normal;
        }
        .body .mengizinkan,
        .body p.mengizinkan {
            text-align: center;
            font-weight: bold;
            letter-spacing: 0.28em;
            margin: 14px 0 12px;
            text-transform: uppercase;
        }
        .body .penutup,
        .body p.penutup {
            text-align: justify;
            margin: 14px 0 0;
        }
        .body table { width: 100%; border-collapse: collapse; margin: 0 0 10px; }
        .body table.surat-info td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
        }
        .body table.surat-info td.col-label {
            width: 22%;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }
        .body table.surat-info td.col-value { width: 62%; }
        .body table.surat-info td.col-note {
            width: 16%;
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
        }
        .body table.surat-info .col-value div { margin: 0 0 2px; }
        .body table.surat-kepada,
        .body table.surat-detail {
            border: 0;
            margin: 0 0 4px;
        }
        .body table.surat-kepada td,
        .body table.surat-detail td {
            border: 0;
            padding: 2px 0;
            vertical-align: top;
        }
        .body table.surat-kepada td.k-label,
        .body table.surat-detail td.d-label {
            width: 140px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .body table.surat-kepada td.k-colon,
        .body table.surat-detail td.d-colon {
            width: 14px;
            text-align: center;
        }
        .body table.surat-kepada td.k-value,
        .body table.surat-detail td.d-value {
            text-align: justify;
        }
        .body table.surat-detail.lebar td.d-label {
            width: 210px;
            text-transform: none;
        }
        .body .paragraf,
        .body p.paragraf {
            text-align: justify;
            margin: 10px 0;
        }
        .footer-table { width: 100%; margin-top: 24px; border-collapse: collapse; }
        .footer-table td { vertical-align: top; border: 0; padding: 0; }
        .qr-block { width: 18%; text-align: left; padding-top: 8px; }
        .qr-block img { width: 58px; height: 58px; }
        .qr-block p { margin: 3px 0 0; font-size: 7.5px; color: #4b5563; line-height: 1.2; width: 72px; }
        .sign-block { width: 48%; text-align: left; }
        .sign-meta { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .sign-meta td { border: 0; padding: 1px 0; vertical-align: top; font-size: 12px; }
        .sign-meta td.sm-label { width: 110px; }
        .sign-meta td.sm-colon { width: 12px; }
        .sign-position { margin: 8px 0 0; text-align: left; }
        .sign-images { position: relative; height: 78px; margin: 4px 0 2px; text-align: left; }
        .sign-images .stamp {
            position: absolute; left: 0; top: 0;
            height: 74px; width: auto; opacity: 0.9;
        }
        .sign-images .signature {
            position: relative; z-index: 2;
            height: 66px; width: auto; margin-left: 28px; margin-top: 6px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 2px 0 0;
            text-align: left;
        }
        .sign-nip { margin: 0; font-size: 11.5px; text-align: left; }
        .doc-footer {
            margin-top: 16px;
            font-size: 8.5px;
            color: #6B7280;
            border-top: 1px solid #D1D5DB;
            padding-top: 5px;
            font-family: DejaVu Sans, sans-serif;
        }
    </style>
</head>
<body>
    @if (! empty($letterheadPath) && is_file($letterheadPath))
        <div class="header-image">
            <img src="{{ $letterheadPath }}" alt="Kop surat">
        </div>
    @else
        <div class="header">
            <h1>{{ config('diklat.institution.name') }}</h1>
            <p>{{ config('diklat.institution.unit') }}</p>
            <p>{{ config('diklat.institution.city') }}</p>
        </div>
    @endif

    <div class="body">
        {!! $bodyHtml !!}
    </div>

    @php
        $signatureFile = null;
        if (! empty($signatory->signature_path)) {
            $candidate = \Illuminate\Support\Facades\Storage::disk('public')->path($signatory->signature_path);
            $signatureFile = is_file($candidate) ? $candidate : null;
        }

        $stampFile = null;
        if (! empty($signatory->stamp_path)) {
            $candidate = \Illuminate\Support\Facades\Storage::disk('public')->path($signatory->stamp_path);
            $stampFile = is_file($candidate) ? $candidate : null;
        }
    @endphp

    <table class="footer-table">
        <tr>
            <td class="qr-block">
                @if ($showFooterQr ?? true)
                    @if (! empty($qrPath) && is_file($qrPath))
                        <img src="{{ $qrPath }}" alt="QR Code">
                    @endif
                    <p>Pindai untuk verifikasi</p>
                @endif
            </td>
            <td style="width:34%"></td>
            <td class="sign-block">
                <table class="sign-meta">
                    <tr>
                        <td class="sm-label">Ditetapkan di</td>
                        <td class="sm-colon">:</td>
                        <td>{{ config('diklat.institution.city') }}</td>
                    </tr>
                    <tr>
                        <td class="sm-label">Pada Tanggal</td>
                        <td class="sm-colon">:</td>
                        <td>{{ \App\Support\IndonesianDate::short($issuedAt) }}</td>
                    </tr>
                </table>
                <p class="sign-position">{{ $signatory->position }}</p>
                <div class="sign-images">
                    @if ($stampFile)
                        <img class="stamp" src="{{ $stampFile }}" alt="Stempel">
                    @endif
                    @if ($signatureFile)
                        <img class="signature" src="{{ $signatureFile }}" alt="Tanda tangan">
                    @else
                        <div style="height:66px;"></div>
                    @endif
                </div>
                <p class="sign-name">{{ $signatory->name }}</p>
                @if ($signatory->nip)
                    <p class="sign-nip">Nip. {{ $signatory->nip }}</p>
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        Dokumen ini diterbitkan secara elektronik. Verifikasi: {{ $verificationUrl }}
    </div>
</body>
</html>
