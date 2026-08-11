@props([
    'align' => 'left',
])

@php
    $alignments = [
        'left' => 'left-0 origin-top-left',
        'right' => 'right-0 origin-top-right',
    ];
@endphp

<div
    x-data="{ open: false }"
    class="relative inline-block text-left"
    @click.outside="open = false"
    {{ $attributes }}
>
    <div @click="open = !open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-cloak
        class="absolute z-50 mt-2 min-w-[12rem] rounded-[var(--radius-lg)] border border-border bg-white p-1 shadow-elevated dark:border-slate-800 dark:bg-slate-950 {{ $alignments[$align] ?? $alignments['left'] }}"
        @click="open = false"
    >
        {{ $content }}
    </div>
</div>
