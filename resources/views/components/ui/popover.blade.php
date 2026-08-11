@props([
    'align' => 'left',
    'width' => '16rem',
])

@php
    $alignments = [
        'left' => 'left-0 origin-top-left',
        'right' => 'right-0 origin-top-right',
    ];
@endphp

<div
    x-data="{ open: false }"
    class="relative inline-block"
    @keydown.escape.window="open = false"
    {{ $attributes }}
>
    <div
        @click="open = !open"
        :aria-expanded="open"
        aria-haspopup="true"
    >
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
        @click.outside="open = false"
        x-cloak
        class="absolute z-[var(--ds-z-dropdown)] mt-2 rounded-[var(--radius-lg)] border border-border bg-white p-3 shadow-elevated dark:border-slate-800 dark:bg-slate-950 {{ $alignments[$align] ?? $alignments['left'] }}"
        style="width: {{ $width }};"
        role="dialog"
        :aria-hidden="!open"
    >
        {{ $content }}
    </div>
</div>
