<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Pengajuan</title>
    <style>
        body { font-family: Georgia, 'Times New Roman', serif; margin: 24px; color: #111827; }
        h1 { color: #6E0323; margin-bottom: 4px; }
        .meta { color: #6B7280; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #E5E7EB; padding: 8px; text-align: left; }
        th { background: #F8FAFC; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.print()">Cetak</button>
    <h1>Data Pengajuan — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>No. Registrasi</th>
                <th>Pemohon</th>
                <th>Layanan</th>
                <th>Judul</th>
                <th>Unit Tujuan</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>SLA</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->displayNumber() }}</td>
                    <td>{{ $record->applicant?->full_name }}</td>
                    <td>{{ $record->service?->name }}</td>
                    <td>{{ $record->title }}</td>
                    <td>{{ $record->hospitalUnits->pluck('name')->implode(', ') }}</td>
                    <td>{{ ($record->submitted_at ?? $record->created_at)?->format('d/m/Y H:i') }}</td>
                    <td>{{ $record->status?->label() }}</td>
                    <td>{{ $record->slaLabel() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
