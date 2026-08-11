@props([
    'placeholder' => 'Cari...',
])

<div {{ $attributes->merge(['class' => 'relative w-full']) }}>
    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-text-secondary">
        <x-heroicon-o-magnifying-glass class="h-4 w-4" />
    </div>

    <input
        type="search"
        placeholder="{{ $placeholder }}"
        {{ $attributes->except('class')->merge([
            'class' => 'ds-input pl-10 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100',
        ]) }}
    />
</div>
