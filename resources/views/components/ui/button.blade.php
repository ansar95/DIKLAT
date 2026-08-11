@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'disabled' => false,
    'loading' => false,
    'icon' => null,
    'iconPosition' => 'left',
    'wireTarget' => null,
])

@php
    $isDisabled = $disabled || $loading;

    $variants = [
        'primary' => 'bg-primary text-white shadow-soft hover:bg-primary-700 focus-visible:ring-primary/30 dark:bg-primary-600 dark:hover:bg-primary-700',
        'secondary' => 'bg-secondary text-white shadow-soft hover:bg-secondary-600 focus-visible:ring-secondary/30 dark:bg-secondary-600 dark:hover:bg-secondary-700',
        'outline' => 'border border-border bg-white text-text-primary shadow-soft hover:bg-slate-50 focus-visible:ring-primary/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800',
        'ghost' => 'text-text-primary hover:bg-slate-100 focus-visible:ring-primary/20 dark:text-slate-100 dark:hover:bg-slate-800',
        'danger' => 'bg-danger text-white shadow-soft hover:bg-red-700 focus-visible:ring-danger/30',
        'success' => 'bg-success text-white shadow-soft hover:bg-green-700 focus-visible:ring-success/30',
    ];

    $sizes = [
        'sm' => 'h-8 gap-1.5 px-3 text-xs',
        'md' => 'h-10 gap-2 px-4 text-sm',
        'lg' => 'h-11 gap-2.5 px-5 text-sm',
    ];

    $iconSizes = [
        'sm' => 'h-3.5 w-3.5',
        'md' => 'h-4 w-4',
        'lg' => 'h-5 w-5',
    ];

    $classes = implode(' ', [
        'ds-focus ds-ripple inline-flex items-center justify-center rounded-[var(--radius-md)] font-medium transition duration-150',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $isDisabled ? 'pointer-events-none opacity-60' : '',
    ]);

    $spinnerSize = $size === 'sm' ? 'sm' : 'md';
    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
@endphp

@if ($href && ! $isDisabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <x-ui.spinner :size="$spinnerSize" class="shrink-0" />
        @elseif ($icon && $iconPosition === 'left')
            <x-dynamic-component :component="$icon" :class="$iconClass" />
        @endif

        <span>{{ $slot }}</span>

        @if ($icon && $iconPosition === 'right' && ! $loading)
            <x-dynamic-component :component="$icon" :class="$iconClass" />
        @endif
    </a>
@else
    <button
        type="{{ $type }}"
        @disabled($isDisabled)
        @if ($wireTarget)
            wire:loading.attr="disabled"
            wire:target="{{ $wireTarget }}"
        @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <x-ui.spinner :size="$spinnerSize" class="shrink-0" />
            <span>{{ $slot }}</span>
        @elseif ($wireTarget)
            <span wire:loading wire:target="{{ $wireTarget }}" class="inline-flex items-center gap-inherit">
                <x-ui.spinner :size="$spinnerSize" class="shrink-0" />
            </span>

            <span wire:loading.remove wire:target="{{ $wireTarget }}" class="inline-flex items-center gap-inherit">
                @if ($icon && $iconPosition === 'left')
                    <x-dynamic-component :component="$icon" :class="$iconClass" />
                @endif
                <span>{{ $slot }}</span>
                @if ($icon && $iconPosition === 'right')
                    <x-dynamic-component :component="$icon" :class="$iconClass" />
                @endif
            </span>
        @else
            @if ($icon && $iconPosition === 'left')
                <x-dynamic-component :component="$icon" :class="$iconClass" />
            @endif

            <span>{{ $slot }}</span>

            @if ($icon && $iconPosition === 'right')
                <x-dynamic-component :component="$icon" :class="$iconClass" />
            @endif
        @endif
    </button>
@endif
