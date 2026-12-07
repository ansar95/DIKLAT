{{-- Perbandingan nominal invoice vs transfer. Variabel: $invoiceAmount, $transferAmount --}}
@php
    $difference = round((float) $transferAmount - (float) $invoiceAmount, 2);
    $verdict = match (true) {
        $difference == 0 => ['label' => 'SESUAI', 'class' => 'border-green-200 bg-green-50 text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200', 'icon' => 'heroicon-o-check-circle'],
        $difference < 0 => ['label' => 'KURANG BAYAR', 'class' => 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200', 'icon' => 'heroicon-o-exclamation-triangle'],
        default => ['label' => 'LEBIH BAYAR', 'class' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200', 'icon' => 'heroicon-o-information-circle'],
    };
@endphp
<div class="grid gap-3 sm:grid-cols-4">
    <div class="rounded-xl border border-border p-3 dark:border-slate-800">
        <p class="text-xs text-text-secondary">Nominal Invoice</p>
        <p class="mt-1 text-base font-bold">{{ \App\Models\Magang\MagangTagihan::rupiah($invoiceAmount) }}</p>
    </div>
    <div class="rounded-xl border border-border p-3 dark:border-slate-800">
        <p class="text-xs text-text-secondary">Nominal Transfer</p>
        <p class="mt-1 text-base font-bold">{{ \App\Models\Magang\MagangTagihan::rupiah($transferAmount) }}</p>
    </div>
    <div class="rounded-xl border border-border p-3 dark:border-slate-800">
        <p class="text-xs text-text-secondary">Selisih</p>
        <p @class(['mt-1 text-base font-bold', 'text-danger' => $difference < 0, 'text-amber-600' => $difference > 0])>
            {{ $difference > 0 ? '+' : ($difference < 0 ? '−' : '') }}{{ \App\Models\Magang\MagangTagihan::rupiah(abs($difference)) }}
        </p>
    </div>
    <div class="flex items-center justify-center gap-2 rounded-xl border p-3 text-sm font-bold {{ $verdict['class'] }}">
        <x-dynamic-component :component="$verdict['icon']" class="h-5 w-5" />
        {{ $verdict['label'] }}
    </div>
</div>
