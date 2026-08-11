@props([
    'count' => 0,
])

<div
    x-data="{ open: false }"
    class="relative"
    @click.outside="open = false"
    {{ $attributes }}
>
    <button
        type="button"
        class="ds-focus relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-border text-text-secondary transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900"
        @click="open = !open"
        :aria-expanded="open"
        aria-label="Notifikasi"
    >
        <x-heroicon-o-bell class="h-5 w-5" />

        @if ($count > 0)
            <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-white">
                {{ $count > 99 ? '99+' : $count }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-cloak
        class="absolute right-0 z-50 mt-2 w-80 origin-top-right overflow-hidden rounded-[var(--radius-lg)] border border-border bg-white shadow-elevated dark:border-slate-800 dark:bg-slate-950"
    >
        <div class="flex items-center justify-between border-b border-border/80 px-4 py-3 dark:border-slate-800">
            <h3 class="text-sm font-semibold text-text-primary dark:text-white">Notifikasi</h3>
            @if ($count > 0)
                <span class="text-xs text-text-secondary">{{ $count }} baru</span>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto ds-scrollbar">
            @if (trim($slot) !== '')
                {{ $slot }}
            @else
                <div class="px-4 py-8 text-center text-sm text-text-secondary">
                    Tidak ada notifikasi
                </div>
            @endif
        </div>
    </div>
</div>
