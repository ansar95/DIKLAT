<div>
    <x-ui.card class="overflow-hidden">
        <div class="border-b border-border bg-slate-50 px-6 py-5 dark:bg-slate-900">
            <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Hasil Verifikasi</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">VERIFIKASI SURAT</h1>
        </div>

        <div class="space-y-6 px-6 py-6">
            <div class="flex flex-wrap items-center gap-3">
                @if ($isValid)
                    <x-ui.badge variant="success" size="lg">✓ SURAT VALID</x-ui.badge>
                @else
                    <x-ui.badge variant="danger" size="lg">SURAT TIDAK BERLAKU</x-ui.badge>
                @endif
            </div>

            <div class="ds-grid-2 text-sm">
                @foreach ([
                    'Nomor Surat' => $surat->nomor_surat,
                    'Jenis Surat' => \App\Support\Enums\LetterType::MagangCompletion->label(),
                    'Nama' => $surat->snapshot('nama_pemohon', '—'),
                    'Institusi' => $surat->snapshot('nama_institusi', '—'),
                    'Program Studi' => $surat->snapshot('program_studi', '—'),
                    'Periode Magang' => $surat->periodLabel(),
                    'Tanggal Surat' => $surat->snapshot('tanggal_surat', '—'),
                    'Penandatangan' => $surat->signatoryName(),
                    'Jabatan' => $surat->signatoryPosition(),
                ] as $label => $value)
                    <div>
                        <p class="text-xs text-text-secondary">{{ $label }}</p>
                        <p class="font-semibold">{{ $value }}</p>
                    </div>
                @endforeach
            </div>

            @if ($isValid)
                <x-ui.alert type="success" title="Surat sah">
                    Dokumen ini diterbitkan secara resmi melalui sistem DIKLAT RSUD Daya Kota Makassar.
                </x-ui.alert>
            @else
                <x-ui.alert type="danger" title="Surat tidak berlaku">
                    Surat ini telah dibatalkan dan tidak lagi berlaku.
                    @if ($surat->replacedBy?->nomor_surat)
                        Surat telah diterbitkan ulang dengan nomor {{ $surat->replacedBy->nomor_surat }}.
                    @endif
                </x-ui.alert>
            @endif
        </div>
    </x-ui.card>
</div>
