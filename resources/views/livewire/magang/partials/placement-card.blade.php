{{-- Kartu penempatan peserta. Variabel: $peserta (relasi penempatan.ruangan & penempatan.ci dimuat) --}}
@php
    $placement = $peserta->placementSummary();
    $current = $peserta->currentPenempatan();
    $next = $peserta->nextPenempatan();
    $canViewPlacement = auth()->user()?->can('viewAny', \App\Models\Magang\MagangPenempatan::class);
@endphp

@if ($peserta->isOrientationCompleted() || $placement['valid_count'] > 0)
    <x-ui.card title="Penempatan">
        <x-slot:actions>
            <x-ui.badge :variant="$placement['color']">{{ strtoupper($placement['label']) }}</x-ui.badge>
        </x-slot:actions>

        <dl class="space-y-3 text-sm">
            <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Masa Magang</dt><dd class="text-right font-medium">{{ $peserta->internshipPeriodLabel() }}</dd></div>
            <div class="flex items-center justify-between gap-2"><dt class="text-text-secondary">Jumlah Periode</dt><dd class="text-right">{{ $placement['valid_count'] }}</dd></div>
        </dl>

        @if ($current)
            <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-900 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
                <p class="font-semibold">{{ $current->periodLabel() }} · {{ $current->dateRange() }}</p>
                <p>{{ $current->ruangan?->name ?? '—' }} · CI {{ $current->ci?->name ?? '—' }}</p>
            </div>
        @elseif ($next)
            <div class="mt-4 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950/30 dark:text-sky-200">
                <p class="text-xs font-semibold uppercase tracking-wide">Mendatang</p>
                <p class="font-semibold">{{ $next->periodLabel() }} · {{ $next->dateRange() }}</p>
                <p>{{ $next->ruangan?->name ?? '—' }} · CI {{ $next->ci?->name ?? '—' }}</p>
            </div>
        @else
            <p class="mt-3 text-sm text-text-secondary">Belum ada penempatan aktif.</p>
        @endif

        @if ($canViewPlacement)
            <div class="mt-4">
                <x-ui.button class="w-full" size="sm" variant="outline" icon="heroicon-o-map-pin" :href="route('magang.penempatan.show', $peserta)" wire:navigate>Kelola Penempatan</x-ui.button>
            </div>
        @endif
    </x-ui.card>
@endif
