<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Data Pemohon</title>
    <style>
        body { font-family: "Plus Jakarta Sans", Arial, sans-serif; color: #111827; margin: 24px; }
        h1 { color: #6E0323; margin-bottom: 4px; }
        .meta { color: #6B7280; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #E5E7EB; padding: 8px; text-align: left; font-size: 13px; }
        th { background: #F8FAFC; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.print()">Cetak</button>
    <h1>Data Pemohon — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>HP</th>
                <th>Jenis Kelamin</th>
                <th>Kampus</th>
                <th>Jenjang</th>
                <th>Program Studi</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->full_name }}</td>
                    <td>{{ $record->email }}</td>
                    <td>{{ $record->phone }}</td>
                    <td>{{ $record->gender?->label() }}</td>
                    <td>{{ $record->campus?->name }}</td>
                    <td>{{ $record->educationLevel?->name }}</td>
                    <td>{{ $record->studyProgram?->name }}</td>
                    <td>{{ $record->is_active ? 'Aktif' : 'Tidak Aktif' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
