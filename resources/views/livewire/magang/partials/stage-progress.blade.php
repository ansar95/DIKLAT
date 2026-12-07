{{-- Ringkasan proses magang. Variabel: $stages (MagangPenilaianAkhirService::stageProgress()), $compact (opsional, kolom sempit) --}}
<ol @class([
    'grid gap-3',
    'sm:grid-cols-2 lg:grid-cols-3' => ! ($compact ?? false),
    '2xl:grid-cols-6' => ! ($compact ?? false) && count($stages) <= 6,
    '2xl:grid-cols-7' => ! ($compact ?? false) && count($stages) > 6,
    'gap-2' => $compact ?? false,
])>
    @foreach ($stages as $stage)
        <li @class([
            'flex items-start gap-3 rounded-[var(--radius-md)] border px-3 py-2.5',
            'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-950/30' => $stage['state'] === 'done',
            'border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30' => $stage['state'] === 'current',
            'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/30' => $stage['state'] === 'failed',
            'border-border bg-white dark:border-slate-800 dark:bg-slate-900' => $stage['state'] === 'pending',
        ])>
            <span @class([
                'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-white',
                'bg-success' => $stage['state'] === 'done',
                'bg-warning' => $stage['state'] === 'current',
                'bg-danger' => $stage['state'] === 'failed',
                'bg-slate-300 dark:bg-slate-700' => $stage['state'] === 'pending',
            ])>
                @if ($stage['state'] === 'done')
                    <x-heroicon-s-check class="h-4 w-4" />
                @elseif ($stage['state'] === 'failed')
                    <x-heroicon-s-x-mark class="h-4 w-4" />
                @else
                    <span class="text-xs font-semibold">{{ $loop->iteration }}</span>
                @endif
            </span>
            <span class="min-w-0">
                <span class="block text-xs font-semibold uppercase tracking-wide text-text-secondary">{{ $stage['label'] }}</span>
                <span class="block text-sm font-medium">{{ $stage['state'] === 'done' ? '✓ ' : '' }}{{ $stage['status'] }}</span>
            </span>
        </li>
    @endforeach
</ol>
