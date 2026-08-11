@props([
    'variant' => 'line',
    'lines' => 3,
])

@php
    $lineWidths = ['w-full', 'w-11/12', 'w-4/5', 'w-3/5', 'w-2/3'];
@endphp

@if ($variant === 'circle')
    <div {{ $attributes->merge(['class' => 'ds-skeleton h-12 w-12 rounded-full']) }}></div>
@elseif ($variant === 'card')
    <div {{ $attributes->merge(['class' => 'ds-skeleton rounded-[var(--radius-lg)] p-6']) }}>
        <div class="ds-skeleton mb-4 h-4 w-1/3 rounded-md"></div>
        <div class="space-y-2">
            @for ($i = 0; $i < max(1, (int) $lines); $i++)
                <div @class(['ds-skeleton h-3 rounded-md', $lineWidths[$i % count($lineWidths)]])></div>
            @endfor
        </div>
    </div>
@elseif ($variant === 'table-row')
    <div {{ $attributes->merge(['class' => 'flex items-center gap-4 px-5 py-4']) }}>
        <div class="ds-skeleton h-8 w-8 shrink-0 rounded-full"></div>
        <div class="min-w-0 flex-1 space-y-2">
            <div class="ds-skeleton h-3 w-1/4 rounded-md"></div>
            <div class="ds-skeleton h-3 w-1/2 rounded-md"></div>
        </div>
        <div class="ds-skeleton h-8 w-20 rounded-md"></div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'space-y-2']) }}>
        @for ($i = 0; $i < max(1, (int) $lines); $i++)
            <div @class(['ds-skeleton h-3 rounded-md', $lineWidths[$i % count($lineWidths)]])></div>
        @endfor
    </div>
@endif
