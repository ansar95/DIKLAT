<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Surat Izin</title>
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
    <h1>Laporan Surat Izin — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>No. Surat</th>
                <th>Registrasi</th>
                <th>Pemohon</th>
                <th>Penandatangan</th>
                <th>Terbit</th>
                <th>Status</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->letter_number }}</td>
                    <td>{{ $record->application?->displayNumber() }}</td>
                    <td>{{ $record->application?->applicant?->full_name }}</td>
                    <td>{{ $record->signatory?->name }}</td>
                    <td>{{ $record->issued_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $record->status?->label() }}</td>
                    <td>{{ $record->emailed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
