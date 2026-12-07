{{-- Ringkasan posisi peserta. Variabel: $summary (MagangPeserta::progressSummary()), $invoiceUrl (?string) --}}
@php
    $invoiceUrl = $invoiceUrl ?? null;
@endphp
<dl class="space-y-3 text-sm">
    <div class="flex items-center justify-between gap-2">
        <dt class="text-text-secondary">Status Pendaftaran</dt>
        <dd><x-ui.badge :variant="$summary['registration']['color']">{{ $summary['registration']['label'] }}</x-ui.badge></dd>
    </div>
    <div class="flex items-center justify-between gap-2">
        <dt class="text-text-secondary">Status Tarif</dt>
        <dd><x-ui.badge :variant="$summary['tariff']['color']">{{ $summary['tariff']['label'] }}</x-ui.badge></dd>
    </div>
    <div class="flex items-center justify-between gap-2">
        <dt class="text-text-secondary">Tagihan</dt>
        <dd class="text-right">
            @if ($summary['invoice'])
                @if ($invoiceUrl)
                    <a href="{{ $invoiceUrl }}" class="font-semibold text-primary hover:underline" wire:navigate>{{ $summary['invoice']->invoice_number }}</a>
                @else
                    <span class="font-semibold">{{ $summary['invoice']->invoice_number }}</span>
                @endif
                <span class="block text-xs text-text-secondary">{{ $summary['invoice']->formattedAmount() }}</span>
            @else
                <span class="text-text-secondary">—</span>
            @endif
        </dd>
    </div>
    <div class="flex items-center justify-between gap-2">
        <dt class="text-text-secondary">Status Pembayaran</dt>
        <dd><x-ui.badge :variant="$summary['payment']['color']">{{ $summary['payment']['label'] }}</x-ui.badge></dd>
    </div>
    <div class="flex items-center justify-between gap-2">
        <dt class="text-text-secondary">Status Orientasi</dt>
        <dd><x-ui.badge :variant="$summary['orientation']['color']">{{ $summary['orientation']['label'] }}</x-ui.badge></dd>
    </div>
    <div class="border-t border-border pt-3 dark:border-slate-800">
        <dt class="text-xs text-text-secondary">Status Selanjutnya</dt>
        <dd class="mt-1">
            @if ($summary['next']['placement_ready'])
                <div class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm font-semibold text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
                    <x-heroicon-o-check-badge class="h-5 w-5 shrink-0" />
                    SIAP DITEMPATKAN
                </div>
            @elseif ($summary['next']['ready'])
                <div class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm font-semibold text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
                    <x-heroicon-o-check-badge class="h-5 w-5 shrink-0" />
                    SIAP DIJADWALKAN ORIENTASI
                </div>
            @else
                <x-ui.badge :variant="$summary['next']['color']">{{ $summary['next']['label'] }}</x-ui.badge>
            @endif
        </dd>
    </div>
</dl>
