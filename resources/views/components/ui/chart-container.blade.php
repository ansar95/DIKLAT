@props([
    'title' => null,
    'subtitle' => null,
    'height' => '16rem',
])

<div {{ $attributes->merge(['class' => 'ds-card overflow-hidden [&:hover]:transform-none [&:hover]:shadow-[var(--shadow-card)]']) }}>
    @if ($title || $subtitle)
        <div class="border-b border-border/80 px-5 py-4 dark:border-slate-800">
            @if ($title)
                <h3 class="text-base font-semibold text-text-primary dark:text-white">{{ $title }}</h3>
            @endif
            @if ($subtitle)
                <p class="mt-0.5 text-sm text-text-secondary">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    <div class="px-5 py-4" style="min-height: {{ $height }};">
        {{ $slot }}
    </div>
</div>
