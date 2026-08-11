@props([
    'title' => null,
])

@php
    $authUser = auth()->user();
@endphp

<header class="sticky top-0 z-[var(--ds-z-sticky)] border-b border-border/80 bg-white/80 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/80">
    <div class="flex h-[var(--ds-navbar)] items-center gap-3 px-4 sm:px-6 lg:px-8">
        <x-ui.icon-button
            icon="heroicon-o-bars-3"
            label="Buka menu navigasi"
            variant="outline"
            class="lg:hidden"
            @click="sidebarOpen = true"
        />

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-text-primary dark:text-white">
                {{ $title ?? config('diklat.institution.name') }}
            </p>
            <p class="truncate text-xs text-text-secondary">
                Sistem Pengelolaan Izin Penelitian & Pengambilan Data
            </p>
        </div>

        <div class="flex items-center gap-2">
            <div class="hidden md:block">
                <x-ui.search-box
                    class="w-64 lg:w-72"
                    placeholder="Cari permohonan, pemohon..."
                />
            </div>

            <x-ui.tooltip text="Ganti tema tampilan" position="bottom">
                <x-ui.icon-button
                    icon="heroicon-o-sun"
                    label="Ganti tema gelap/terang"
                    variant="outline"
                    onclick="window.diklatTheme.toggle()"
                    class="dark:hidden"
                />
            </x-ui.tooltip>
            <x-ui.icon-button
                icon="heroicon-o-moon"
                label="Ganti tema gelap/terang"
                variant="outline"
                onclick="window.diklatTheme.toggle()"
                class="hidden dark:inline-flex"
            />

            <livewire:notifications.bell />

            @auth
                <x-ui.dropdown align="right">
                    <x-slot:trigger>
                        <button
                            type="button"
                            class="ds-focus inline-flex items-center gap-2 rounded-xl border border-border py-1.5 pl-1.5 pr-3 text-sm transition-ds hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900"
                            aria-label="Menu profil"
                        >
                            <x-ui.avatar
                                :name="$authUser->name"
                                :src="$authUser->avatarUrl()"
                                size="sm"
                                status="online"
                            />
                            <span class="hidden text-left sm:block">
                                <span class="block text-xs font-semibold text-text-primary dark:text-white">{{ $authUser->name }}</span>
                                <span class="block max-w-[140px] truncate text-[11px] text-text-secondary">{{ $authUser->email }}</span>
                            </span>
                            <x-heroicon-o-chevron-down class="hidden h-4 w-4 text-text-secondary sm:block" />
                        </button>
                    </x-slot:trigger>

                    <x-slot:content>
                        <div class="py-1">
                            <div class="px-3 py-2">
                                <p class="text-sm font-semibold text-text-primary dark:text-white">{{ $authUser->name }}</p>
                                <p class="text-xs text-text-secondary">{{ $authUser->email }}</p>
                            </div>
                            <div class="my-1 border-t border-border dark:border-slate-800"></div>
                            @if (Route::has('profile.edit'))
                                <a
                                    href="{{ route('profile.edit') }}"
                                    class="block px-3 py-2 text-sm text-text-secondary transition-ds hover:bg-slate-50 hover:text-text-primary dark:hover:bg-slate-800"
                                    wire:navigate
                                >
                                    Profil
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="block">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full px-3 py-2 text-left text-sm text-danger transition-ds hover:bg-slate-50 dark:hover:bg-slate-800"
                                >
                                    Logout
                                </button>
                            </form>
                        </div>
                    </x-slot:content>
                </x-ui.dropdown>
            @endauth
        </div>
    </div>
</header>
