@props([
    'tabs' => [],
    'active' => null,
])

@php
    $defaultActive = $active ?? ($tabs[0]['key'] ?? '');
@endphp

<div
    x-data="{
        active: @js($defaultActive),
        select(key) {
            this.active = key;
            this.$dispatch('tab-selected', { key });
        },
    }"
    {{ $attributes->merge(['class' => 'w-full']) }}
>
    @if (count($tabs))
        <div class="flex gap-1 overflow-x-auto border-b border-border/80 dark:border-slate-800" role="tablist">
            @foreach ($tabs as $tab)
                <button
                    type="button"
                    role="tab"
                    @click="select(@js($tab['key']))"
                    :aria-selected="active === @js($tab['key'])"
                    :class="active === @js($tab['key'])
                        ? 'border-primary text-primary'
                        : 'border-transparent text-text-secondary hover:text-text-primary dark:hover:text-slate-200'"
                    class="ds-focus shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition"
                >
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="mt-4">
        {{ $slot }}
    </div>
</div>
