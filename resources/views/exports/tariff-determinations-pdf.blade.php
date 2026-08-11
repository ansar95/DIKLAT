<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Penetapan Tarif</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #6E0323; }
        .meta { color: #6B7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #E5E7EB; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #F8FAFC; font-size: 9px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>Penetapan Tarif — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>No. Registrasi</th>
                <th>Pemohon</th>
                <th>Layanan</th>
                <th>Judul</th>
                <th>Lolos Verifikasi</th>
                <th>Tarif</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->displayNumber() }}</td>
                    <td>{{ $record->applicant?->full_name }}</td>
                    <td>{{ $record->service?->name }}</td>
                    <td>{{ $record->title }}</td>
                    <td>{{ $record->verification_completed_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $record->invoice?->formattedTotal() ?? '—' }}</td>
                    <td>{{ $record->status?->label() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
