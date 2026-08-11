@props([
    'title' => 'Filter',
    'defaultOpen' => false,
])

<div
    x-data="{ open: @js($defaultOpen) }"
    {{ $attributes->merge(['class' => 'ds-card overflow-hidden [&:hover]:transform-none [&:hover]:shadow-[var(--shadow-card)]']) }}
>
    <button
        type="button"
        class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left transition hover:bg-slate-50/80 dark:hover:bg-slate-900/50"
        @click="open = !open"
        :aria-expanded="open"
    >
        <div class="flex items-center gap-2">
            <x-heroicon-o-funnel class="h-4 w-4 text-text-secondary" />
            <span class="text-sm font-semibold text-text-primary dark:text-white">{{ $title }}</span>
        </div>

        <x-heroicon-o-chevron-down
            class="h-4 w-4 text-text-secondary transition"
            ::class="{ 'rotate-180': open }"
        />
    </button>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
        class="border-t border-border/80 dark:border-slate-800"
    >
        <div class="space-y-4 px-5 py-4">
            {{ $slot }}
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2 border-t border-border/80 px-5 py-3 dark:border-slate-800">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
