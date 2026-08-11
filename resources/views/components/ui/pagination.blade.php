@props([
    'paginator',
])

@if ($paginator->hasPages())
    <nav
        role="navigation"
        aria-label="Pagination"
        {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between']) }}
    >
        <p class="text-sm text-text-secondary">
            Menampilkan
            <span class="font-medium text-text-primary dark:text-white">{{ $paginator->firstItem() ?? 0 }}</span>
            –
            <span class="font-medium text-text-primary dark:text-white">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-medium text-text-primary dark:text-white">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-9 items-center rounded-lg border border-border px-3 text-sm text-text-secondary opacity-50 dark:border-slate-700">
                    <x-heroicon-o-chevron-left class="mr-1 h-4 w-4" />
                    Sebelumnya
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    class="ds-focus inline-flex h-9 items-center rounded-lg border border-border bg-white px-3 text-sm font-medium text-text-primary transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
                >
                    <x-heroicon-o-chevron-left class="mr-1 h-4 w-4" />
                    Sebelumnya
                </a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-primary px-3 text-sm font-semibold text-white">
                        {{ $page }}
                    </span>
                @else
                    <a
                        href="{{ $url }}"
                        class="ds-focus inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-border bg-white px-3 text-sm font-medium text-text-primary transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
                    >
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    class="ds-focus inline-flex h-9 items-center rounded-lg border border-border bg-white px-3 text-sm font-medium text-text-primary transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800"
                >
                    Selanjutnya
                    <x-heroicon-o-chevron-right class="ml-1 h-4 w-4" />
                </a>
            @else
                <span class="inline-flex h-9 items-center rounded-lg border border-border px-3 text-sm text-text-secondary opacity-50 dark:border-slate-700">
                    Selanjutnya
                    <x-heroicon-o-chevron-right class="ml-1 h-4 w-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
