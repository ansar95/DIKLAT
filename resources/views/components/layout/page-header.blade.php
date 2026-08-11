@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
])

<header {{ $attributes->merge(['class' => 'mb-6']) }}>
    @if (count($breadcrumbs))
        <div class="mb-3">
            <x-ui.breadcrumb :items="$breadcrumbs" show-home />
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0 flex-1">
            <h1 class="ds-heading-2 text-text-primary dark:text-white">{{ $title }}</h1>

            @if ($description)
                <p class="mt-1 text-sm text-text-secondary">{{ $description }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endisset
    </div>

    @if (! $slot->isEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</header>
