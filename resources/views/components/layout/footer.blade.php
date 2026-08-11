<footer class="border-t border-border/80 px-4 py-4 sm:px-6 lg:px-8 dark:border-slate-800">
    <div class="mx-auto flex max-w-7xl flex-col gap-1 text-xs text-text-secondary sm:flex-row sm:items-center sm:justify-between">
        <p>
            &copy; {{ date('Y') }} {{ config('diklat.institution.name') }} — {{ config('diklat.institution.unit') }}
        </p>
        <p class="font-medium text-primary/80">
            {{ config('diklat.name') }}
        </p>
    </div>
</footer>
