@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
    'hoverable' => false,
])

@php
    $hasHeader = $title || $subtitle || isset($header) || isset($actions);
    $hasFooter = isset($footer);

    $cardClasses = implode(' ', array_filter([
        'ds-card overflow-hidden',
        $hoverable ? 'ds-card-interactive cursor-pointer' : '',
        $attributes->get('class'),
    ]));
@endphp

<div {{ $attributes->except('class')->merge(['class' => $cardClasses]) }}>
    @if ($hasHeader)
        <div class="flex items-start justify-between gap-4 border-b border-border/80 px-5 py-4 dark:border-slate-800">
            <div class="min-w-0 flex-1">
                @isset($header)
                    {{ $header }}
                @else
                    @if ($title)
                        <h3 class="text-base font-semibold text-text-primary dark:text-white">{{ $title }}</h3>
                    @endif
                    @if ($subtitle)
                        <p class="mt-0.5 text-sm text-text-secondary">{{ $subtitle }}</p>
                    @endif
                @endisset
            </div>

            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class([
        'px-5 py-4' => $padding,
        'p-0' => ! $padding,
    ])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-border/80 px-5 py-4 dark:border-slate-800">
            {{ $footer }}
        </div>
    @endisset
</div>
