<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @isset($title)
            {{ $title }} · {{ config('diklat.name') }}
        @else
            {{ config('diklat.name') }}
        @endisset
    </title>

    <script>
        (function () {
            const stored = localStorage.getItem('diklat_theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (stored === 'dark' || (!stored && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body
    class="ds-page h-full text-text-primary dark:text-slate-100"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('diklat_sidebar_collapsed') === '1'
            || (localStorage.getItem('diklat_sidebar_collapsed') === null && window.innerWidth < 1280 && window.innerWidth >= 1024),
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('diklat_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
        },
        closeMobileSidebar() {
            this.sidebarOpen = false;
        }
    }"
    x-init="
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) sidebarOpen = false;
        });
        $watch('sidebarOpen', value => {
            document.body.classList.toggle('overflow-hidden', value && window.innerWidth < 1024);
        });
    "
    @keydown.escape.window="if (sidebarOpen) sidebarOpen = false"
    x-cloak
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[80] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
    >
        Loncat ke konten
    </a>

    <div class="flex min-h-screen">
        <x-layout.sidebar />

        <div
            class="flex min-h-screen min-w-0 flex-1 flex-col transition-all duration-300"
            :class="sidebarCollapsed ? 'lg:pl-[var(--ds-sidebar-collapsed)]' : 'lg:pl-[var(--ds-sidebar-expanded)]'"
        >
            <x-layout.navbar :title="$title ?? null" />

            <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8" tabindex="-1">
                <div class="ds-container animate-fade-in">
                    @isset($breadcrumbs)
                        <div class="mb-4">
                            <x-ui.breadcrumb :items="$breadcrumbs" />
                        </div>
                    @endisset

                    @isset($header)
                        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <div class="min-w-0">
                                {{ $header }}
                            </div>
                            @isset($actions)
                                <div class="flex flex-wrap items-center gap-2">
                                    {{ $actions }}
                                </div>
                            @endisset
                        </div>
                    @endisset

                    {{ $slot }}
                </div>
            </main>

            <x-layout.footer />
        </div>
    </div>

    <x-ui.toast />
    <livewire:ui.confirm-action />

    @livewireScripts
    @stack('scripts')
</body>
</html>
