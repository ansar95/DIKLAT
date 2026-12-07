{{-- Kartu seminar (opsional) peserta. Variabel: $peserta, $seminar (MagangSeminarService::card), $seminarTimeline, $seminarReadiness --}}
@php
    $pengajuan = $peserta->seminarAktif;
    $canViewSeminar = auth()->user()?->can('viewAny', \App\Models\Magang\MagangSeminarPengajuan::class);
    $canChooseSeminar = auth()->user()?->can('choose', [\App\Models\Magang\MagangSeminarPengajuan::class, $peserta]);
@endphp

<x-ui.card title="Seminar">
    <x-slot:actions>
        <x-ui.badge :variant="$seminar['color']">{{ strtoupper($seminar['status']) }}</x-ui.badge>
    </x-slot:actions>

    <dl class="space-y-3 text-sm">
        <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Pilihan</dt><dd class="text-right font-medium">{{ $seminar['option'] }}</dd></div>
        <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Status</dt><dd class="text-right"><x-ui.badge size="sm" :variant="$seminar['color']">{{ $seminar['status'] }}</x-ui.badge></dd></div>
        @if ($pengajuan?->title)
            <div class="flex items-start justify-between gap-2"><dt class="shrink-0 text-text-secondary">Judul</dt><dd class="text-right">{{ $pengajuan->title }}</dd></div>
        @endif
        <div class="flex items-center justify-between gap-2">
            <dt class="text-text-secondary">Nomor Seminar</dt>
            <dd class="text-right">
                @if ($seminar['code'] && $canViewSeminar)
                    <a href="{{ route('magang.seminar.jadwal.show', $seminar['row']->jadwal_id) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $seminar['code'] }}</a>
                @else
                    <span class="font-semibold">{{ $seminar['code'] ?? '—' }}</span>
                @endif
            </dd>
        </div>
        <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Tanggal</dt><dd class="text-right font-medium">{{ $seminar['date'] ?? '—' }}</dd></div>
        <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Waktu</dt><dd class="text-right">{{ $seminar['time'] ?? '—' }}</dd></div>
        <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Lokasi</dt><dd class="text-right">{{ $seminar['location'] ?? '—' }}</dd></div>
        <div class="flex items-center justify-between gap-2">
            <dt class="text-text-secondary">Kehadiran</dt>
            <dd class="text-right">
                @if ($seminar['attendance'])
                    <x-ui.badge size="sm" :variant="$seminar['attendance_color']">{{ $seminar['attendance'] }}</x-ui.badge>
                @else
                    —
                @endif
            </dd>
        </div>
    </dl>

    <div @class([
        'mt-4 flex items-start gap-2 rounded-lg border px-3 py-2 text-sm',
        'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200' => $seminarReadiness['ready'],
        'border-border bg-slate-50 text-text-secondary dark:border-slate-800 dark:bg-slate-900/40' => ! $seminarReadiness['ready'],
    ])>
        <x-dynamic-component :component="$seminarReadiness['ready'] ? 'heroicon-o-check-badge' : 'heroicon-o-clock'" class="mt-0.5 h-5 w-5 shrink-0" />
        <div>
            <p class="font-semibold">{{ $seminarReadiness['ready'] ? 'SIAP SURAT KETERANGAN SELESAI' : 'BELUM SIAP SURAT KETERANGAN SELESAI' }}</p>
            @if ($seminarReadiness['reason'])<p>{{ $seminarReadiness['reason'] }}</p>@endif
        </div>
    </div>

    @if ($peserta->hasCompletedFinalAssessment())
        <div class="mt-4 border-t border-border pt-4 dark:border-slate-800">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-text-secondary">Timeline Seminar</p>
            <x-ui.timeline :items="$seminarTimeline" />
        </div>
    @endif

    @if ($canViewSeminar || $canChooseSeminar)
        <div class="mt-4 flex flex-col gap-2">
            @if ($pengajuan?->isParticipating() && $canViewSeminar)
                <x-ui.button class="w-full" size="sm" variant="outline" icon="heroicon-o-eye" :href="route('magang.seminar.show', $pengajuan)" wire:navigate>Buka Pengajuan Seminar</x-ui.button>
            @elseif ($peserta->hasCompletedFinalAssessment() && $canChooseSeminar)
                <x-ui.button class="w-full" size="sm" variant="outline" icon="heroicon-o-hand-raised" :href="route('magang.seminar.pilihan', $peserta)" wire:navigate>
                    {{ $pengajuan === null ? 'Catat Pilihan Seminar' : 'Lihat Pilihan Seminar' }}
                </x-ui.button>
            @endif
        </div>
    @endif
</x-ui.card>
