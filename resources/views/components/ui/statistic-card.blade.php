@props([
    'label',
    'value',
    'change' => null,
    'trend' => 'neutral',
    'icon' => null,
    'tone' => 'primary',
    'href' => null,
])

@php
    $tones = [
        'primary' => 'bg-primary/10 text-primary',
        'secondary' => 'bg-secondary/10 text-secondary-700 dark:text-secondary-300',
        'success' => 'bg-green-50 text-success dark:bg-green-950/40',
        'warning' => 'bg-amber-50 text-warning dark:bg-amber-950/40',
        'danger' => 'bg-red-50 text-danger dark:bg-red-950/40',
    ];

    $trendStyles = [
        'up' => 'text-success',
        'down' => 'text-danger',
        'neutral' => 'text-text-secondary',
    ];

    $trendIcons = [
        'up' => 'heroicon-o-arrow-trending-up',
        'down' => 'heroicon-o-arrow-trending-down',
        'neutral' => 'heroicon-o-minus',
    ];

    $cardClass = 'ds-card block p-5 transition '.($href
        ? 'hover:border-primary/30 hover:shadow-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30'
        : '[&:hover]:transform-none [&:hover]:shadow-[var(--shadow-card)]');
@endphp

@if ($href)
    <a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => $cardClass]) }}>
@else
    <div {{ $attributes->merge(['class' => $cardClass]) }}>
@endif
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium text-text-secondary">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-text-primary dark:text-white">{{ $value }}</p>

            @if ($change !== null)
                <div class="mt-2 flex items-center gap-1 text-xs font-medium {{ $trendStyles[$trend] ?? $trendStyles['neutral'] }}">
                    <x-dynamic-component :component="$trendIcons[$trend] ?? $trendIcons['neutral']" class="h-3.5 w-3.5" />
                    <span>{{ $change }}</span>
                </div>
            @endif
        </div>

        @if ($icon)
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['primary'] }}">
                <x-dynamic-component :component="$icon" class="h-5 w-5" />
            </div>
        @endif
    </div>
@if ($href)
    </a>
@else
    </div>
@endif
