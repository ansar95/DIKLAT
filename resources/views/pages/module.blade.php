<x-layouts.app :title="$title">
    <x-layout.page-header
        :title="$title"
        :description="$description ?? null"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => $title],
        ]"
    />

    <x-ui.card class="animate-slide-up">
        <x-ui.empty-state
            :title="$title"
            :description="$description"
            :icon="$icon"
        />
    </x-ui.card>
</x-layouts.app>
