<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Audit Trail</title>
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
    <h1>Audit Trail — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Modul</th>
                <th>Aktivitas</th>
                <th>Registrasi</th>
                <th>IP</th>
                <th>Hasil</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->occurred_at instanceof \DateTimeInterface ? $record->occurred_at->format('d/m/Y H:i') : $record->occurred_at }}</td>
                    <td>{{ $record->user_name }}</td>
                    <td>{{ $record->module }}</td>
                    <td>{{ $record->activity }}</td>
                    <td>{{ $record->registration_number ?? '—' }}</td>
                    <td>{{ $record->ip_address ?? '—' }}</td>
                    <td>{{ $record->result ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
