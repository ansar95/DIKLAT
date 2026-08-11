@props([
    'title' => 'Belum ada data',
    'description' => 'Data akan muncul di sini setelah tersedia.',
    'icon' => 'heroicon-o-inbox',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-text-secondary dark:bg-slate-800 dark:text-slate-400">
        <x-dynamic-component :component="$icon" class="h-7 w-7" />
    </div>

    <h3 class="text-base font-semibold text-text-primary dark:text-white">{{ $title }}</h3>
    <p class="mt-1 max-w-sm text-sm text-text-secondary">{{ $description }}</p>

    @isset($actions)
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
