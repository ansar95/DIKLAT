@props([
    'name' => '',
    'src' => null,
    'size' => 'md',
    'status' => null,
])

@php
    $sizes = [
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-10 w-10 text-sm',
        'lg' => 'h-12 w-12 text-base',
        'xl' => 'h-16 w-16 text-lg',
    ];

    $statusSizes = [
        'sm' => 'h-2 w-2 border',
        'md' => 'h-2.5 w-2.5 border-2',
        'lg' => 'h-3 w-3 border-2',
        'xl' => 'h-3.5 w-3.5 border-2',
    ];

    $statusColors = [
        'online' => 'bg-success',
        'offline' => 'bg-slate-400 dark:bg-slate-600',
        'busy' => 'bg-danger',
    ];

    $initials = collect(explode(' ', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('');

    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $statusSizeClass = $statusSizes[$size] ?? $statusSizes['md'];
@endphp

<div {{ $attributes->merge(['class' => 'relative inline-flex shrink-0']) }}>
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $name ?: 'Avatar' }}"
            @class([
                'rounded-full object-cover ring-2 ring-white dark:ring-slate-900',
                $sizeClass,
            ])
        />
    @else
        <span
            @class([
                'inline-flex items-center justify-center rounded-full bg-primary/10 font-semibold text-primary ring-2 ring-white dark:bg-primary/20 dark:ring-slate-900',
                $sizeClass,
            ])
            aria-hidden="true"
        >
            {{ $initials ?: '?' }}
        </span>
    @endif

    @if ($status && isset($statusColors[$status]))
        <span
            class="absolute bottom-0 right-0 rounded-full border-white dark:border-slate-900 {{ $statusSizeClass }} {{ $statusColors[$status] }}"
            aria-label="{{ $status === 'online' ? 'Online' : ($status === 'busy' ? 'Sibuk' : 'Offline') }}"
        ></span>
    @endif
</div>
