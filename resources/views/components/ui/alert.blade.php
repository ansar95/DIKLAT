@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $types = [
        'info' => [
            'container' => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900/50 dark:bg-sky-950/40 dark:text-sky-100',
            'icon' => 'heroicon-o-information-circle',
            'iconColor' => 'text-sky-500',
        ],
        'success' => [
            'container' => 'border-green-200 bg-green-50 text-green-900 dark:border-green-900/50 dark:bg-green-950/40 dark:text-green-100',
            'icon' => 'heroicon-o-check-circle',
            'iconColor' => 'text-success',
        ],
        'warning' => [
            'container' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-100',
            'icon' => 'heroicon-o-exclamation-triangle',
            'iconColor' => 'text-warning',
        ],
        'danger' => [
            'container' => 'border-red-200 bg-red-50 text-red-900 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-100',
            'icon' => 'heroicon-o-x-circle',
            'iconColor' => 'text-danger',
        ],
    ];

    $config = $types[$type] ?? $types['info'];
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    {{ $attributes->merge(['class' => 'flex gap-3 rounded-[var(--radius-md)] border p-4 ' . $config['container']]) }}
    role="alert"
>
    <x-dynamic-component :component="$config['icon']" class="h-5 w-5 shrink-0 {{ $config['iconColor'] }}" />

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="text-sm font-semibold">{{ $title }}</p>
        @endif
        <div @class(['text-sm', 'mt-1' => $title, 'opacity-90' => true])>
            {{ $slot }}
        </div>
    </div>

    @if ($dismissible)
        <button
            type="button"
            class="ds-focus shrink-0 rounded-md p-1 opacity-70 transition hover:opacity-100"
            @click="show = false"
            aria-label="Tutup"
        >
            <x-heroicon-o-x-mark class="h-4 w-4" />
        </button>
    @endif
</div>
