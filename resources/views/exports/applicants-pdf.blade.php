<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Pemohon</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #6E0323; }
        .meta { color: #6B7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #E5E7EB; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #F8FAFC; font-size: 10px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>Data Pemohon — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>HP</th>
                <th>Kampus</th>
                <th>Prodi</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->full_name }}</td>
                    <td>{{ $record->email }}</td>
                    <td>{{ $record->phone }}</td>
                    <td>{{ $record->campus?->name }}</td>
                    <td>{{ $record->studyProgram?->name }}</td>
                    <td>{{ $record->is_active ? 'Aktif' : 'Tidak Aktif' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
