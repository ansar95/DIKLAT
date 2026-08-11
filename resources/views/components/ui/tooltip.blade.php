@props([
    'text',
    'position' => 'top',
])

@php
    $positions = [
        'top' => 'bottom-full left-1/2 mb-2 -translate-x-1/2',
        'bottom' => 'top-full left-1/2 mt-2 -translate-x-1/2',
        'left' => 'right-full top-1/2 mr-2 -translate-y-1/2',
        'right' => 'left-full top-1/2 ml-2 -translate-y-1/2',
    ];
@endphp

<div
    x-data="{ show: false }"
    class="relative inline-flex"
    @mouseenter="show = true"
    @mouseleave="show = false"
    @focusin="show = true"
    @focusout="show = false"
    {{ $attributes }}
>
    {{ $slot }}

    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-cloak
        role="tooltip"
        class="pointer-events-none absolute z-[var(--ds-z-tooltip)] whitespace-nowrap rounded-[var(--radius-md)] bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-elevated dark:bg-slate-700 {{ $positions[$position] ?? $positions['top'] }}"
    >
        {{ $text }}
    </div>
</div>
