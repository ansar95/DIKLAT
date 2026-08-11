<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Verifikasi Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #6E0323; }
        .meta { color: #6B7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #E5E7EB; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #F8FAFC; font-size: 8px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>Verifikasi Pembayaran — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Registrasi</th>
                <th>Pemohon</th>
                <th>Layanan</th>
                <th>Tagihan</th>
                <th>Transfer</th>
                <th>Tgl Transfer</th>
                <th>Upload</th>
                <th>Status Bayar</th>
                <th>Status Permohonan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->invoice?->invoice_number }}</td>
                    <td>{{ $record->application?->displayNumber() }}</td>
                    <td>{{ $record->applicant?->full_name }}</td>
                    <td>{{ $record->application?->service?->name }}</td>
                    <td>{{ $record->invoice?->formattedTotal() }}</td>
                    <td>{{ $record->formattedAmount() }}</td>
                    <td>{{ $record->transfer_date?->format('d/m/Y') }}</td>
                    <td>{{ $record->submitted_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $record->status?->label() }}</td>
                    <td>{{ $record->application?->status?->label() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
