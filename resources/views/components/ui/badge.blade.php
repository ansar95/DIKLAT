@props([
    'variant' => 'primary',
    'size' => 'md',
    'soft' => true,
])

@php
    $solidVariants = [
        'primary' => 'bg-primary text-white',
        'secondary' => 'bg-secondary text-white',
        'success' => 'bg-success text-white',
        'warning' => 'bg-warning text-white',
        'danger' => 'bg-danger text-white',
        'gray' => 'bg-slate-500 text-white dark:bg-slate-600',
        'info' => 'bg-sky-500 text-white',
    ];

    $softVariants = [
        'primary' => 'bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-200',
        'secondary' => 'bg-secondary/10 text-secondary-700 dark:bg-secondary/20 dark:text-secondary-200',
        'success' => 'bg-green-50 text-success dark:bg-green-950/40 dark:text-green-300',
        'warning' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300',
        'danger' => 'bg-red-50 text-danger dark:bg-red-950/40 dark:text-red-300',
        'gray' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
        'info' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300',
    ];

    $sizes = [
        'sm' => 'px-2 py-0.5 text-[11px]',
        'md' => 'px-2.5 py-0.5 text-xs',
        'lg' => 'px-3 py-1 text-sm',
    ];

    $variantClasses = $soft ? ($softVariants[$variant] ?? $softVariants['primary']) : ($solidVariants[$variant] ?? $solidVariants['primary']);

    $classes = implode(' ', [
        'inline-flex items-center rounded-full font-medium leading-none',
        $variantClasses,
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
