@props([
    'icon',
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'disabled' => false,
    'label',
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-primary text-white shadow-soft hover:bg-primary-700 focus-visible:ring-primary/30 dark:bg-primary-600 dark:hover:bg-primary-700',
        'secondary' => 'bg-secondary text-white shadow-soft hover:bg-secondary-600 focus-visible:ring-secondary/30 dark:bg-secondary-600 dark:hover:bg-secondary-700',
        'outline' => 'border border-border bg-white text-text-primary shadow-soft hover:bg-slate-50 focus-visible:ring-primary/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800',
        'ghost' => 'text-text-primary hover:bg-slate-100 focus-visible:ring-primary/20 dark:text-slate-100 dark:hover:bg-slate-800',
        'danger' => 'bg-danger text-white shadow-soft hover:bg-red-700 focus-visible:ring-danger/30',
    ];

    $sizes = [
        'sm' => 'h-8 w-8',
        'md' => 'h-10 w-10',
        'lg' => 'h-11 w-11',
    ];

    $iconSizes = [
        'sm' => 'h-4 w-4',
        'md' => 'h-5 w-5',
        'lg' => 'h-5 w-5',
    ];

    $classes = implode(' ', [
        'ds-focus ds-ripple inline-flex shrink-0 items-center justify-center rounded-[var(--radius-md)] transition duration-150',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $disabled ? 'pointer-events-none opacity-60' : '',
    ]);

    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
@endphp

@if ($href && ! $disabled)
    <a
        href="{{ $href }}"
        aria-label="{{ $label }}"
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <x-dynamic-component :component="$icon" :class="$iconClass" />
    </a>
@else
    <button
        type="{{ $type }}"
        aria-label="{{ $label }}"
        @disabled($disabled)
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <x-dynamic-component :component="$icon" :class="$iconClass" />
    </button>
@endif
