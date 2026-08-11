<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Masuk' }} · {{ config('diklat.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-slate-50 text-text-primary antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="relative flex min-h-screen flex-col lg:flex-row">
        <div class="relative flex flex-1 flex-col justify-center overflow-hidden bg-gradient-to-br from-[#6E0323] via-[#8B0530] to-[#14B8B1] px-6 py-12 text-white lg:px-12 lg:py-16">
            <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-16 -right-16 h-64 w-64 rounded-full bg-[#14B8B1]/30 blur-3xl"></div>

            <div class="relative mx-auto w-full max-w-lg">
                <div class="mb-8 inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 text-xl font-bold shadow-lg backdrop-blur">
                    RD
                </div>
                <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">
                    DIKLAT RSUD Daya
                </h1>
                <p class="mt-4 text-lg text-white/90">
                    {{ config('diklat.institution.name') }}
                </p>
                <p class="mt-2 text-sm text-white/75">
                    {{ config('diklat.institution.unit') }}
                </p>
                <p class="mt-8 max-w-md text-sm leading-relaxed text-white/80">
                    Sistem pengelolaan izin penelitian dan pengambilan data — portal petugas internal DIKLAT.
                </p>
            </div>
        </div>

        <div class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div @class(['w-full', 'max-w-2xl' => ! empty($wide), 'max-w-md' => empty($wide)])>
                {{ $slot }}
            </div>
        </div>
    </div>

    <x-ui.toast />
    @livewireScripts
</body>
</html>
