@props([
    'multiple' => false,
    'items' => [],
])

<div
    x-data="{
        openItems: @js($multiple ? [] : (isset($items[0]['id']) ? [$items[0]['id']] : [])),
        multiple: @js($multiple),
        toggle(id) {
            if (this.multiple) {
                this.openItems = this.openItems.includes(id)
                    ? this.openItems.filter(item => item !== id)
                    : [...this.openItems, id];
            } else {
                this.openItems = this.openItems.includes(id) ? [] : [id];
            }
        },
        isOpen(id) {
            return this.openItems.includes(id);
        },
    }"
    {{ $attributes->merge(['class' => 'divide-y divide-border/80 overflow-hidden rounded-[var(--radius-lg)] border border-border/80 dark:divide-slate-800 dark:border-slate-800']) }}
>
    @if (count($items))
        @foreach ($items as $accordionItem)
            @php
                $accordionId = (string) ($accordionItem['id'] ?? $loop->index);
            @endphp
            <div x-data="{ id: @js($accordionId) }">
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-3 bg-white px-5 py-4 text-left transition hover:bg-slate-50 dark:bg-slate-950 dark:hover:bg-slate-900"
                    @click="toggle(id)"
                    :aria-expanded="isOpen(id)"
                >
                    <span class="text-sm font-semibold text-text-primary dark:text-white">{{ $accordionItem['title'] }}</span>
                    <span class="inline-flex transition" :class="isOpen(id) ? 'rotate-180' : ''">
                        <x-heroicon-o-chevron-down class="h-4 w-4 text-text-secondary" />
                    </span>
                </button>

                <div
                    x-show="isOpen(id)"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    x-cloak
                    class="border-t border-border/80 bg-slate-50/50 px-5 py-4 text-sm text-text-secondary dark:border-slate-800 dark:bg-slate-900/40"
                >
                    {!! $accordionItem['content'] ?? '' !!}
                </div>
            </div>
        @endforeach
    @else
        {{ $slot }}
    @endif
</div>
