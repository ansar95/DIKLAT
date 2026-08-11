@props([
    'value' => 0,
    'label' => null,
    'size' => 'md',
    'tone' => 'primary',
    'showValue' => false,
])

@php
    $clampedValue = max(0, min(100, (float) $value));

    $sizes = [
        'sm' => 'h-1.5',
        'md' => 'h-2.5',
    ];

    $tones = [
        'primary' => 'bg-primary',
        'secondary' => 'bg-secondary',
        'success' => 'bg-success',
        'warning' => 'bg-warning',
        'danger' => 'bg-danger',
    ];

    $trackSize = $sizes[$size] ?? $sizes['md'];
    $barTone = $tones[$tone] ?? $tones['primary'];
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($label || $showValue)
        <div class="mb-1.5 flex items-center justify-between gap-2">
            @if ($label)
                <span class="text-sm font-medium text-text-primary dark:text-slate-100">{{ $label }}</span>
            @else
                <span></span>
            @endif

            @if ($showValue)
                <span class="text-xs font-medium tabular-nums text-text-secondary">{{ round($clampedValue) }}%</span>
            @endif
        </div>
    @endif

    <div
        class="w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800 {{ $trackSize }}"
        role="progressbar"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ round($clampedValue) }}"
        @if ($label) aria-label="{{ $label }}" @endif
    >
        <div
            class="h-full rounded-full transition-all duration-300 ease-out {{ $barTone }}"
            style="width: {{ $clampedValue }}%;"
        ></div>
    </div>
</div>
