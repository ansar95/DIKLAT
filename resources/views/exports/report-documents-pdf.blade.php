<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Arsip Dokumen</title>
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
    <h1>Arsip Dokumen — DIKLAT RSUD Daya</h1>
    <p class="meta">Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} · Total: {{ $records->count() }} data</p>
    <table>
        <thead>
            <tr>
                <th>Registrasi</th>
                <th>Pemohon</th>
                <th>Persyaratan</th>
                <th>File</th>
                <th>Status</th>
                <th>Diunggah</th>
                <th>Versi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->application?->displayNumber() }}</td>
                    <td>{{ $record->application?->applicant?->full_name }}</td>
                    <td>{{ $record->requirement?->name }}</td>
                    <td>{{ $record->original_name }}</td>
                    <td>{{ $record->verification_status?->label() }}</td>
                    <td>{{ $record->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $record->updated_at?->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
