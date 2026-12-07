@php
    $authUser = auth()->user();

    $canSeeNavItem = function (?string $permission) use ($authUser): bool {
        if (! $authUser) {
            return false;
        }

        if ($authUser->isSuperAdmin()) {
            return true;
        }

        // Menu tanpa permission eksplisit disembunyikan dari non–Super Admin.
        if (! $permission) {
            return false;
        }

        return $authUser->hasEffectivePermission($permission);
    };

    $navigation = collect(config('navigation.main', []))
        ->filter(fn (array $item) => config('diklat.modules.'.$item['module'], true) || ($item['disabled'] ?? false))
        ->reject(fn (array $item) => ($item['only_pemohon'] ?? false) && ! $authUser?->isPemohon())
        ->reject(fn (array $item) => ($item['only_magang_portal'] ?? false) && ! $authUser?->isMagangPortalUser())
        ->map(function (array $item) use ($canSeeNavItem) {
            if (! empty($item['children'])) {
                $item['children'] = collect($item['children'])
                    ->filter(fn (array $child) => $canSeeNavItem($child['permission'] ?? null))
                    ->values()
                    ->all();
            }

            return $item;
        })
        ->filter(function (array $item) use ($canSeeNavItem, $authUser) {
            if ($item['disabled'] ?? false) {
                return true;
            }

            // Menu khusus pemohon: Super Admin tidak perlu melihatnya.
            if (($item['only_pemohon'] ?? false) && $authUser?->isSuperAdmin() && ! $authUser->isPemohon()) {
                return false;
            }

            if (! empty($item['children'])) {
                if (! $canSeeNavItem($item['permission'] ?? null)) {
                    return false;
                }

                return count($item['children']) > 0;
            }

            return $canSeeNavItem($item['permission'] ?? null);
        });
@endphp

<div
    x-show="sidebarOpen"
    x-transition.opacity
    class="ds-overlay lg:hidden"
    @click="sidebarOpen = false"
    style="display: none;"
    aria-hidden="true"
></div>

<aside
    id="app-sidebar"
    class="fixed inset-y-0 left-0 z-[50] flex w-[var(--ds-sidebar-expanded)] flex-col border-r border-border bg-white/95 shadow-soft backdrop-blur-md transition-all duration-300 dark:border-slate-800 dark:bg-slate-950/95"
    :class="{
        '-translate-x-full lg:translate-x-0': !sidebarOpen,
        'lg:w-[var(--ds-sidebar-collapsed)]': sidebarCollapsed,
        'lg:w-[var(--ds-sidebar-expanded)]': !sidebarCollapsed
    }"
    :aria-label="'Navigasi utama'"
>
    <div class="flex h-[var(--ds-navbar)] items-center gap-3 border-b border-border px-4 dark:border-slate-800">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-sm font-bold text-white shadow-soft">
            RD
        </div>
        <div class="min-w-0" x-show="!sidebarCollapsed" x-transition.opacity>
            <p class="truncate text-sm font-semibold tracking-tight text-text-primary dark:text-white">
                {{ config('diklat.name') }}
            </p>
            <p class="truncate text-xs text-text-secondary">
                {{ config('diklat.institution.unit') }}
            </p>
        </div>
        <button
            type="button"
            class="ds-focus ml-auto inline-flex h-9 w-9 items-center justify-center rounded-lg text-text-secondary hover:bg-slate-50 dark:hover:bg-slate-900 lg:hidden"
            @click="sidebarOpen = false"
            aria-label="Tutup menu"
        >
            <x-heroicon-o-x-mark class="h-5 w-5" />
        </button>
    </div>

    <nav class="ds-scrollbar flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu aplikasi">
        @foreach ($navigation as $item)
            @php
                $disabled = $item['disabled'] ?? false;
                $children = $item['children'] ?? [];
                $isActive = ! $disabled && (
                    request()->routeIs($item['route'])
                    || collect($children)->contains(fn ($child) => request()->routeIs($child['route']))
                );
                $icon = $item['icon'];
                $badge = $item['badge'] ?? null;
            @endphp

            @if (count($children) > 0 && ! $disabled)
                <div x-data="{ open: {{ $isActive ? 'true' : 'false' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="if (sidebarCollapsed) { sidebarCollapsed = false; localStorage.setItem('diklat_sidebar_collapsed', '0'); open = true; } else { open = !open }"
                        @class([
                            'ds-nav-item group w-full',
                            'ds-nav-item-active bg-primary/10 text-primary' => $isActive,
                            'text-text-secondary hover:bg-slate-50 hover:text-text-primary dark:hover:bg-slate-900' => ! $isActive,
                        ])
                        :aria-expanded="open"
                    >
                        <x-dynamic-component
                            :component="'heroicon-o-'.$icon"
                            @class([
                                'h-5 w-5 shrink-0',
                                'text-primary' => $isActive,
                                'text-slate-400 group-hover:text-primary' => ! $isActive,
                            ])
                        />
                        <span class="flex-1 truncate text-left" x-show="!sidebarCollapsed">{{ $item['label'] }}</span>
                        <x-heroicon-o-chevron-down
                            class="h-4 w-4 shrink-0 transition"
                            x-show="!sidebarCollapsed"
                            ::class="open ? 'rotate-180' : ''"
                        />
                    </button>

                    <div
                        x-show="open && !sidebarCollapsed"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="ml-4 space-y-1 border-l border-border pl-3 dark:border-slate-800"
                    >
                        @foreach ($children as $child)
                            <a
                                href="{{ Route::has($child['route']) ? route($child['route']) : '#' }}"
                                @click="closeMobileSidebar()"
                                @class([
                                    'block rounded-lg px-3 py-2 text-sm transition-ds',
                                    'bg-secondary/10 font-medium text-secondary' => request()->routeIs($child['route']),
                                    'text-text-secondary hover:bg-slate-50 hover:text-text-primary dark:hover:bg-slate-900' => ! request()->routeIs($child['route']),
                                ])
                                wire:navigate
                            >
                                {{ $child['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a
                    href="{{ (! $disabled && Route::has($item['route'])) ? route($item['route']) : '#' }}"
                    @click="if (! {{ $disabled ? 'true' : 'false' }}) closeMobileSidebar()"
                    @class([
                        'ds-nav-item group',
                        'pointer-events-none opacity-50' => $disabled,
                        'ds-nav-item-active bg-primary text-white shadow-soft' => $isActive && ! $disabled,
                        'text-text-secondary hover:bg-slate-50 hover:text-text-primary dark:hover:bg-slate-900' => ! $isActive && ! $disabled,
                    ])
                    @if (! $disabled) wire:navigate @endif
                    @if ($disabled) aria-disabled="true" tabindex="-1" @endif
                >
                    <x-dynamic-component
                        :component="'heroicon-o-'.$icon"
                        @class([
                            'h-5 w-5 shrink-0',
                            'text-white' => $isActive && ! $disabled,
                            'text-slate-400 group-hover:text-primary' => ! $isActive || $disabled,
                        ])
                    />
                    <span class="flex-1 truncate" x-show="!sidebarCollapsed">{{ $item['label'] }}</span>
                    @if ($badge)
                        <span
                            x-show="!sidebarCollapsed"
                            class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-text-secondary dark:bg-slate-800"
                        >
                            {{ $badge }}
                        </span>
                    @elseif (! empty($item['notification_count']))
                        <span
                            x-show="!sidebarCollapsed"
                            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-secondary px-1 text-[10px] font-bold text-white"
                        >
                            {{ $item['notification_count'] }}
                        </span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-border p-3 dark:border-slate-800">
        <button
            type="button"
            class="ds-focus hidden w-full items-center justify-center gap-2 rounded-xl border border-border px-3 py-2 text-xs font-medium text-text-secondary transition-ds hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 lg:flex"
            @click="toggleSidebar()"
            :aria-pressed="sidebarCollapsed"
            aria-controls="app-sidebar"
        >
            <x-heroicon-o-arrows-right-left class="h-4 w-4" />
            <span x-show="!sidebarCollapsed">Ciutkan menu</span>
        </button>
    </div>
</aside>
