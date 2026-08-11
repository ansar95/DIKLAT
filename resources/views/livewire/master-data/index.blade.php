<div>
    <x-layout.page-header
        :title="$title"
        :description="$description"
        :breadcrumbs="[
            ['label' => 'Master Data'],
        ]"
    />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($modules as $module)
            <a
                href="{{ route($module['route']) }}"
                wire:navigate
                class="group ds-card block p-5 transition hover:border-primary/30 hover:shadow-soft"
            >
                <div class="flex items-start gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary transition group-hover:bg-primary group-hover:text-white">
                        <x-dynamic-component :component="$module['icon']" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold text-text-primary dark:text-white">{{ $module['label'] }}</h3>
                            <x-ui.badge variant="secondary" soft>{{ $module['count'] }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm text-text-secondary">{{ $module['description'] }}</p>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</div>
