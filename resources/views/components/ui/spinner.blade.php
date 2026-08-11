@props([
    'size' => 'md',
    'label' => null,
])

@php
    $sizes = [
        'sm' => 'h-4 w-4 border-2',
        'md' => 'h-5 w-5 border-2',
        'lg' => 'h-8 w-8 border-[3px]',
        'xl' => 'h-10 w-10 border-[3px]',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }} role="status">
    <span
        @class([
            'inline-block animate-spin rounded-full border-current border-r-transparent text-primary',
            $sizes[$size] ?? $sizes['md'],
        ])
        aria-hidden="true"
    ></span>

    @if ($label)
        <span class="text-sm text-text-secondary">{{ $label }}</span>
    @endif

    <span class="sr-only">{{ $label ?? 'Memuat...' }}</span>
</div>
