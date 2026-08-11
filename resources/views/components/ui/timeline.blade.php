@props([
    'items' => [],
])

<div {{ $attributes->merge(['class' => 'relative']) }}>
    <div class="absolute inset-y-0 left-4 w-px bg-border dark:bg-slate-700" aria-hidden="true"></div>

    <ul class="space-y-6">
        @foreach ($items as $item)
            @php
                $status = $item['status'] ?? 'default';
                $statusStyles = [
                    'completed' => 'border-success bg-success/10 text-success',
                    'current' => 'border-primary bg-primary/10 text-primary',
                    'pending' => 'border-border bg-white text-text-secondary dark:border-slate-700 dark:bg-slate-900',
                    'default' => 'border-border bg-white text-text-secondary dark:border-slate-700 dark:bg-slate-900',
                ];
            @endphp

            <li class="relative flex gap-4 pl-10">
                <span @class([
                    'absolute left-0 flex h-8 w-8 items-center justify-center rounded-full border-2',
                    $statusStyles[$status] ?? $statusStyles['default'],
                ])>
                    @if ($status === 'completed')
                        <x-heroicon-o-check class="h-4 w-4" />
                    @elseif ($status === 'current')
                        <span class="h-2.5 w-2.5 rounded-full bg-primary"></span>
                    @else
                        <span class="h-2 w-2 rounded-full bg-current opacity-40"></span>
                    @endif
                </span>

                <div class="min-w-0 flex-1 pb-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-text-primary dark:text-white">
                            {{ $item['title'] ?? '' }}
                        </p>
                        @if (! empty($item['time']))
                            <time class="text-xs text-text-secondary">{{ $item['time'] }}</time>
                        @endif
                    </div>

                    @if (! empty($item['description']))
                        <p class="mt-1 text-sm text-text-secondary">{{ $item['description'] }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
</div>
