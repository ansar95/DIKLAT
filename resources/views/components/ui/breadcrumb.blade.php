@props([
    'items' => [],
    'showHome' => false,
])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'w-full']) }}>
    <ol class="flex flex-wrap items-center gap-1.5 text-sm">
        @if ($showHome)
            <li class="inline-flex items-center">
                <a
                    href="{{ url('/') }}"
                    class="ds-focus inline-flex items-center rounded-md p-1 text-text-secondary transition hover:text-primary dark:text-slate-400 dark:hover:text-primary-300"
                    aria-label="Beranda"
                >
                    <x-heroicon-o-home class="h-4 w-4" />
                </a>
            </li>
            @if (count($items))
                <li class="text-text-secondary dark:text-slate-500" aria-hidden="true">
                    <x-heroicon-o-chevron-right class="h-3.5 w-3.5" />
                </li>
            @endif
        @endif

        @foreach ($items as $index => $item)
            @php
                $isLast = $index === count($items) - 1;
                $label = $item['label'] ?? '';
                $url = $item['url'] ?? null;
            @endphp

            @if ($index > 0)
                <li class="text-text-secondary dark:text-slate-500" aria-hidden="true">
                    <x-heroicon-o-chevron-right class="h-3.5 w-3.5" />
                </li>
            @endif

            <li class="inline-flex items-center">
                @if ($isLast || ! $url)
                    <span
                        class="font-medium text-text-primary dark:text-white"
                        @if ($isLast) aria-current="page" @endif
                    >
                        {{ $label }}
                    </span>
                @else
                    <a
                        href="{{ $url }}"
                        class="ds-focus rounded-md text-text-secondary transition hover:text-primary dark:text-slate-400 dark:hover:text-primary-300"
                    >
                        {{ $label }}
                    </a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
