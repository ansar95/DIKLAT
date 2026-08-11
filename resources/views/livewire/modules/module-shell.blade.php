<div>
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text-primary dark:text-white sm:text-3xl">
                {{ $title }}
            </h1>
            @if ($description !== '')
                <p class="mt-1 max-w-2xl text-sm text-text-secondary">
                    {{ $description }}
                </p>
            @endif
        </div>
    </x-slot:header>

    <x-ui.card>
        <x-ui.empty-state
            :title="'Modul '.$title"
            :description="$description !== '' ? $description : 'Struktur modul sudah tersedia dan siap diimplementasikan pada tahap berikutnya.'"
            :icon="$icon"
        />
    </x-ui.card>
</div>
