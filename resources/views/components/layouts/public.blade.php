<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Verifikasi Surat' }} — {{ config('diklat.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-b from-slate-50 via-white to-rose-50 text-text-primary antialiased">
    <header class="border-b border-border bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-4 py-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-primary">{{ config('diklat.institution.unit') }}</p>
                <p class="text-sm font-medium">{{ config('diklat.institution.name') }}</p>
            </div>
            <p class="text-xs text-text-secondary">Verifikasi Surat Publik</p>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-10">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-3xl px-4 pb-10 text-center text-xs text-text-secondary">
        {{ config('diklat.name') }} · {{ config('diklat.institution.city') }}
    </footer>
</body>
</html>
