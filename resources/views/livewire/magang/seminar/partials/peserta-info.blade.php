@php
    /** @var \App\Models\Magang\MagangPeserta $peserta */
    /** @var \App\Models\Magang\MagangSeminarPengajuan|null $pengajuan */
    $penilaian = $peserta->penilaianAkhir;
    $items = [
        ['label' => 'Nomor Registrasi', 'value' => $peserta->registration_number],
        ['label' => 'Nama', 'value' => $peserta->full_name],
        ['label' => 'Institusi', 'value' => $peserta->suratMasuk?->campus?->name ?? '—'],
        ['label' => 'Program Studi', 'value' => $peserta->studyProgram?->name ?? '—'],
        ['label' => 'Masa Magang', 'value' => $peserta->internshipPeriodLabel()],
        ['label' => 'Penilaian Akhir', 'value' => $penilaian?->isFinal() ? 'Selesai · '.$penilaian->resultLabel() : ($penilaian ? 'Belum final' : 'Belum dinilai')],
        ['label' => 'Tanggal Pengajuan', 'value' => $pengajuan?->submitted_at?->translatedFormat('d F Y H:i') ?? '—'],
    ];
@endphp

<dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($items as $item)
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">{{ $item['label'] }}</dt>
            <dd class="mt-0.5 font-medium text-text-primary dark:text-white">{{ $item['value'] }}</dd>
        </div>
    @endforeach
    <div>
        <dt class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Status Seminar</dt>
        <dd class="mt-1">
            @if ($pengajuan)
                <x-ui.badge :variant="$pengajuan->status->color()">{{ $pengajuan->status->label() }}</x-ui.badge>
            @else
                <x-ui.badge variant="gray">{{ $penilaian?->isFinal() ? 'Belum Memilih' : 'Menunggu Penilaian Akhir' }}</x-ui.badge>
            @endif
        </dd>
    </div>
</dl>
