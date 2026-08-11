@props([
    'title' => null,
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'space-y-4']) }}>
    @if ($title || $description)
        <div>
            @if ($title)
                <h3 class="text-base font-semibold text-text-primary dark:text-white">{{ $title }}</h3>
            @endif
            @if ($description)
                <p class="mt-1 text-sm text-text-secondary">{{ $description }}</p>
            @endif
        </div>
    @endif

    <div class="space-y-4">
        {{ $slot }}
    </div>
</div>
