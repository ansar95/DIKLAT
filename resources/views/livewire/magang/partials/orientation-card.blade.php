{{-- Kartu orientasi peserta. Variabel: $peserta (relasi orientasiPeserta.orientasi & tagihanAktif dimuat) --}}
@php
    $row = $peserta->currentOrientasiPeserta();
    $orientasi = $row?->orientasi;
    $orientationStatus = $peserta->orientationStatus();
    $statusEnum = \App\Support\Enums\MagangPesertaOrientasiStatus::class;
    $canViewOrientation = auth()->user()?->can('viewAny', \App\Models\Magang\MagangOrientasi::class);
    $canScheduleOrientation = auth()->user()?->can('schedule', \App\Models\Magang\MagangOrientasi::class);
    $reason = $orientationStatus === $statusEnum::NotScheduled
        ? app(\App\Services\Magang\MagangOrientasiService::class)->eligibilityReason($peserta)
        : null;
@endphp

<x-ui.card title="Orientasi">
    <x-slot:actions>
        <x-ui.badge :variant="$orientationStatus->color()">{{ strtoupper($orientationStatus->label()) }}</x-ui.badge>
    </x-slot:actions>

    @if ($orientationStatus === $statusEnum::Completed)
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
            <x-heroicon-o-check-badge class="mt-0.5 h-5 w-5 shrink-0" />
            <div>
                <p class="font-semibold">SIAP DITEMPATKAN</p>
                <p>Peserta telah menyelesaikan orientasi dan siap diproses untuk penempatan magang.</p>
            </div>
        </div>
    @elseif ($orientationStatus === $statusEnum::Absent)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
            Peserta tidak hadir pada orientasi dan perlu dijadwalkan ulang.
        </div>
    @endif

    @if ($orientasi)
        <dl class="space-y-3 text-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-text-secondary">Kode</dt>
                <dd class="text-right">
                    @if ($canViewOrientation)
                        <a href="{{ route('magang.orientasi.show', $orientasi) }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $orientasi->code }}</a>
                    @else
                        <span class="font-semibold">{{ $orientasi->code }}</span>
                    @endif
                    <x-ui.badge size="sm" class="ml-1" :variant="$orientasi->status->color()">{{ $orientasi->status->label() }}</x-ui.badge>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Tanggal</dt><dd class="text-right font-medium">{{ $orientasi->formattedDate() }}</dd></div>
            <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Waktu</dt><dd class="text-right">{{ $orientasi->timeRange() }}</dd></div>
            <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Lokasi</dt><dd class="text-right">{{ $orientasi->location }}</dd></div>
            <div class="flex items-center justify-between gap-2">
                <dt class="text-text-secondary">Kehadiran</dt>
                <dd class="text-right">
                    <x-ui.badge :variant="$row->attendance()->color()">{{ $row->attendance()->label() }}</x-ui.badge>
                    @if ($row->attendedTime())<span class="block text-xs text-text-secondary">Jam {{ str_replace(':', '.', $row->attendedTime()) }}</span>@endif
                </dd>
            </div>
        </dl>
    @else
        <p class="text-sm font-semibold">BELUM DIJADWALKAN</p>
        <p class="mt-1 text-sm text-text-secondary">{{ $reason ?? 'Peserta sudah memenuhi syarat dan siap dijadwalkan orientasi.' }}</p>
    @endif

    @if ($canScheduleOrientation && $peserta->canBeScheduledForOrientation())
        <div class="mt-4">
            <x-ui.button class="w-full" size="sm" variant="outline" icon="heroicon-o-calendar-days" :href="route('magang.orientasi.index', ['tampilan' => 'siap', 'q' => $peserta->registration_number])" wire:navigate>
                {{ $orientationStatus === $statusEnum::Absent ? 'Jadwalkan Ulang Orientasi' : 'Jadwalkan Orientasi' }}
            </x-ui.button>
        </div>
    @endif
</x-ui.card>
